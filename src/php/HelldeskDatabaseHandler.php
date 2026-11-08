<?php

namespace OCA\LehrerZimmerOnline\core\database;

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
      "
      CREATE TABLE IF NOT EXISTS users (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(30) NOT NULL DEFAULT 'user',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ",

        // Kategorien zur thematischen Einordnung von Tickets.
        "
        CREATE TABLE IF NOT EXISTS categories (
          id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          name VARCHAR(120) NOT NULL UNIQUE,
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
                description TEXT NOT NULL,
                created_by BIGINT UNSIGNED NOT NULL,
                assigned_to BIGINT UNSIGNED NULL,
                category_id BIGINT UNSIGNED NULL,
                status_id BIGINT UNSIGNED NOT NULL,
                priority_id BIGINT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
                closed_at DATETIME NULL,

                CONSTRAINT fk_tickets_created_by
                FOREIGN KEY (created_by) REFERENCES users(id),

                CONSTRAINT fk_tickets_category
                FOREIGN KEY (category_id) REFERENCES categories(id)
                ON DELETE SET NULL,

                CONSTRAINT fk_tickets_status
                FOREIGN KEY (status_id) REFERENCES ticket_statuses(id),

                CONSTRAINT fk_tickets_priority
                FOREIGN KEY (priority_id) REFERENCES ticket_priorities(id),

                INDEX idx_tickets_status (status_id),
                INDEX idx_tickets_assigned_to (assigned_to)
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
      SimpleTools::exec_pdo_statement($this->pdo, $sql);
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
}
