<?php

namespace OCA\LehrerZimmerOnline\helldesk;

use Exception;
use OCA\LehrerZimmerOnline\core\tools\SimpleTools;
use PDO;

/**
 * Erstellt und initialisiert die für Helldesk benötigten Datenbanktabellen.
 *
 * Die Klasse erwartet eine konfigurierte PDO-Verbindung zu einer MySQL-
 * oder MariaDB-Datenbank.
 */
class HelldeskDatabaseHandler
{
  /** @var PDO Verbindung zur Helldesk-Datenbank */
  private PDO $pdo;

  /**
   * Erzeugt den Database Handler.
   *
   * @param PDO $pdo Verbindung zur Datenbank
   */
  public function __construct(PDO $pdo)
  {
    $this->pdo = $pdo;
  }

  /**
   * Legt die erforderlichen Tabellen an und fügt Standardwerte ein.
   *
   * Die Tabellen werden nur erstellt, wenn sie noch nicht vorhanden sind.
   * Die Status- und Prioritätswerte werden ebenfalls ohne Duplikate
   * eingefügt.
   *
   * @return void
   */
  public function initDatabase(): void
  {
    $tableStatements = [
      // Benutzerkonten für Anfragende und Support-Mitarbeitende.

        // Kategorien zur thematischen Einordnung von Tickets.
        "
        CREATE TABLE IF NOT EXISTS categories (
          id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          name VARCHAR(120) NOT NULL UNIQUE,
          ordernumber BIGINT UNSIGNED,
          description TEXT NULL
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
          ",

          // Statuswerte, auf die Tickets verweisen.
          "
          CREATE TABLE IF NOT EXISTS ticket_statuses (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL UNIQUE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ",

            // Prioritätswerte, auf die Tickets verweisen.
            "
            CREATE TABLE IF NOT EXISTS ticket_priorities (
              id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              name VARCHAR(50) NOT NULL UNIQUE,
              sort_order INT NOT NULL DEFAULT 0
              ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
              ",

              // Supportanfragen mit Status, Priorität und optionaler Zuweisung.
              "
              CREATE TABLE IF NOT EXISTS tickets (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                room  VARCHAR(20),
                description TEXT NOT NULL,
                created_by VARCHAR(20) NOT NULL,
                assigned_to VARCHAR(20) NOT NULL,
                category_id BIGINT UNSIGNED NULL,
                status_id BIGINT UNSIGNED NOT NULL,
                priority_id BIGINT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
                closed_at DATETIME NULL,

          
                CONSTRAINT fk_tickets_category
                FOREIGN KEY (category_id) REFERENCES categories(id)
                ON DELETE SET NULL,

                CONSTRAINT fk_tickets_status
                FOREIGN KEY (status_id) REFERENCES ticket_statuses(id),

                CONSTRAINT fk_tickets_priority
                FOREIGN KEY (priority_id) REFERENCES ticket_priorities(id),

                INDEX idx_tickets_status (status_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                ",

                // Kommentare zu Tickets. filepath kann den Pfad zu einem
                // Dateianhang enthalten; ohne Anhang bleibt das Feld NULL.
                "
                CREATE TABLE IF NOT EXISTS ticket_comments (
                  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  ticket_id BIGINT UNSIGNED NOT NULL,
                  user_id BIGINT UNSIGNED NOT NULL,
                  body TEXT NOT NULL,
                  filepath VARCHAR(1024) NULL,
                  is_internal TINYINT(1) NOT NULL DEFAULT 0,
                  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

                  CONSTRAINT fk_ticket_comments_ticket
                  FOREIGN KEY (ticket_id) REFERENCES tickets(id)
                  ON DELETE CASCADE,

                  CONSTRAINT fk_ticket_comments_user
                  FOREIGN KEY (user_id) REFERENCES users(id),

                  INDEX idx_ticket_comments_ticket (ticket_id)
                  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                  "
    ];

    // Tabellen in der definierten Reihenfolge anlegen, damit
    // referenzierte Tabellen vor ihren Fremdschlüsseln vorhanden sind.
    foreach ($tableStatements as $sql) {
      try {SimpleTools::exec_pdo_statement($this->pdo, $sql);}
      catch(Exception $e)  {
        print_r($sql);
        die();
      }
    }

    // Ergänzt filepath bei Datenbanken, in denen ticket_comments
    // bereits vor dieser Änderung angelegt wurde.
    $this->ensureTicketCommentsFilepath();

    // Die Statuswerte, die Helldesk standardmäßig verwenden soll.
    $statuses = [
      'offen',
      'in Klärung',
      'erwarte Reaktion des Landkreises',
      'in Bearbeitung',
      'geschlossen'
    ];

    foreach ($statuses as $status) {
      // INSERT IGNORE verhindert einen Fehler, wenn der Status
      // wegen des UNIQUE-Schlüssels bereits vorhanden ist.
      SimpleTools::exec_pdo_statement(
        $this->pdo,
        'INSERT IGNORE INTO ticket_statuses (name) VALUES (?)',
                                      [$status]
      );
    }

    // Standardprioritäten für neue Tickets.
    $priorities = [
      ['niedrig', 1],
      ['normal', 2],
      ['hoch', 3],
      ['dringend', 4]
    ];

    foreach ($priorities as [$name, $sortOrder]) {
      SimpleTools::exec_pdo_statement(
        $this->pdo,
        'INSERT IGNORE INTO ticket_priorities (name, sort_order)
      VALUES (?, ?)',
                                      [$name, $sortOrder]
      );
    }
  }

  /**
   * Stellt sicher, dass ticket_comments die Spalte filepath besitzt.
   *
   * Die Prüfung über INFORMATION_SCHEMA ist für MySQL und MariaDB
   * vorgesehen. Die Methode ermöglicht die Aktualisierung bestehender
   * Datenbanken, ohne die Tabelle neu erstellen zu müssen.
   *
   * @return void
   */
  private function ensureTicketCommentsFilepath(): void
  {
    $column = SimpleTools::exec_pdo_and_get_first_line(
      $this->pdo,
      'SELECT COLUMN_NAME
      FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = ?
    AND COLUMN_NAME = ?',
    ['ticket_comments', 'filepath']
    );

    if ($column === null) {
      SimpleTools::exec_pdo_statement(
        $this->pdo,
        'ALTER TABLE ticket_comments
        ADD COLUMN filepath VARCHAR(1024) NULL'
      );
    }
  }

/**
   * Fügt eine neue Kategorie hinzu.
   *
   * @param string      $name        Name der Kategorie
   * @param string|null $description Optionale Beschreibung
   *
   * @return int ID der neu angelegten Kategorie
   *
   * @throws InvalidArgumentException Wenn der Kategoriename leer ist
   * @throws PDOException             Bei einem Datenbankfehler,
   *                                  z. B. bei einem doppelten Namen
   */
  public function addCategorie(string $name,?string $description = null): int {

  $name = trim($name);

    if ($name === '') {
      throw new \InvalidArgumentException(
        'Der Kategoriename darf nicht leer sein.'
      );
    }

    $sql = '
      INSERT INTO categories (name, description)
      VALUES (:name, :description)
    ';

    $statement = $this->pdo->prepare($sql);
    $statement->execute([
      ':name' => $name,
      ':description' => $description,
    ]);

    return (int) $this->pdo->lastInsertId();
  }

  /**
   * Liefert alle Kategorien alphabetisch sortiert zurück.
   */
  public function getCategories(): array {
    $sql = 'SELECT id, name, description,ordernumber FROM categories ORDER BY ordernumber ASC';
    return SimpleTools::exec_pdo_and_get_assoc($this->pdo,$sql);
  }

  /**
   * Liefert alle Tickets zurück, neueste zuerst.
   *
   * @return array<int, array<string, mixed>>
   */
  public function getAllTickets(): array
  {
    $sql = '
    SELECT *
    FROM tickets
    ORDER BY created_at DESC, id DESC
    ';

    return SimpleTools::exec_pdo_and_get_assoc($this->pdo, $sql);
  }


  public function updateCategory(array $array) {
    SimpleTools::updateDatasetRow($this->pdo,"categories",$array,"id");
  }

  public function deleteCategory(int $id) {
    SimpleTools::exec_pdo_statement($this->pdo,"DELETE FROM categories WHERE id=?",array($id));
  }

/**
   * Legt ein neues Ticket an.
   *
   * Pflichtfelder: title, description, created_by, assigned_to,
   * status_id und priority_id. room und category_id sind optional.
   *
   * @param array $ticket Daten des Tickets
   * @return int ID des neu angelegten Tickets
   * @throws \InvalidArgumentException Bei fehlenden oder ungültigen Angaben
   */
  public function createTicket(array $ticket): int
  {
    $requiredFields = [
      'title',
      'description',
      'created_by',
      'assigned_to',
      'status_id',
      'priority_id',
    ];

    foreach ($requiredFields as $field) {
      if (!isset($ticket[$field]) || trim((string) $ticket[$field]) === '') {
        throw new \InvalidArgumentException(
          sprintf('Das Pflichtfeld "%s" fehlt oder ist leer.', $field)
        );
      }
    }

    $statusId = (int) $ticket['status_id'];
    $priorityId = (int) $ticket['priority_id'];

    if ($statusId <= 0 || $priorityId <= 0) {
      throw new \InvalidArgumentException(
        'status_id und priority_id müssen positive IDs sein.'
      );
    }

    $sql = '
      INSERT INTO tickets (
        title,
        room,
        description,
        created_by,
        assigned_to,
        category_id,
        status_id,
        priority_id
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ';

    SimpleTools::exec_pdo_statement($this->pdo, $sql, [
      trim((string) $ticket['title']),
      isset($ticket['room']) && trim((string) $ticket['room']) !== ''
        ? trim((string) $ticket['room'])
        : null,
      trim((string) $ticket['description']),
      trim((string) $ticket['created_by']),
      trim((string) $ticket['assigned_to']),
      isset($ticket['category_id']) && $ticket['category_id'] !== ''
        ? (int) $ticket['category_id']
        : null,
      $statusId,
      $priorityId,
    ]);

    return (int) $this->pdo->lastInsertId();
  }

  /**
   * Löscht ein Ticket anhand seiner ID.
   *
   * @param int $id ID des zu löschenden Tickets
   * @return void
   * @throws \InvalidArgumentException Wenn die ID ungültig ist
   */
  public function removeTicket(int $id)
  {
    if ($id <= 0) {
      throw new \InvalidArgumentException('Die Ticket-ID muss positiv sein.');
    }

    return SimpleTools::exec_pdo_statement($this->pdo,'DELETE FROM tickets WHERE id = ?',[$id]);


  }





}
