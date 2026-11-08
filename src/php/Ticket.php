<?php

namespace OCA\LehrerZimmerOnline\core\models;

use OCA\LehrerZimmerOnline\core\tools\SimpleTools;
use PDO;
use InvalidArgumentException;
use RuntimeException;

/**
 * ORM-Modell für einen Datensatz der Tabelle tickets.
 *
 * Erwartet eine konfigurierte PDO-Verbindung, beispielsweise zu MySQL
 * oder MariaDB. Die Spaltennamen entsprechen dem Schema aus
 * HelldeskDatabaseHandler.
 */
class Ticket
{
    private PDO $pdo;

    public ?int $id = null;
    public string $title = '';
    public string $description = '';
    public ?int $createdBy = null;
    public ?int $assignedTo = null;
    public ?int $categoryId = null;
    public ?int $statusId = null;
    public ?int $priorityId = null;
    public ?string $createdAt = null;
    public ?string $updatedAt = null;
    public ?string $closedAt = null;

    /**
     * Erstellt ein Ticket-Objekt.
     *
     * Die optionalen Daten werden auf bekannte Ticket-Felder begrenzt.
     *
     * @param PDO   $pdo  Verbindung zur Datenbank
     * @param array $data Werte eines Tickets, z. B. aus einem Formular
     */
    public function __construct(PDO $pdo, array $data = [])
    {
        $this->pdo = $pdo;
        $this->fill($data);
    }

    /**
     * Lädt ein Ticket anhand seiner ID.
     *
     * @param PDO $pdo Verbindung zur Datenbank
     * @param int $id  Ticket-ID
     *
     * @return self|null Das Ticket oder null, wenn es nicht gefunden wurde
     */
    public static function findById(PDO $pdo, int $id): ?self
    {
        $row = SimpleTools::exec_pdo_and_get_first_line(
            $pdo,
            'SELECT * FROM tickets WHERE id = ?',
            [$id]
        );

        if ($row === null) {
            return null;
        }

        return new self($pdo, $row);
    }

    /**
     * Lädt alle Tickets eines bestimmten Erstellers.
     *
     * @param PDO $pdo      Verbindung zur Datenbank
     * @param int $createdBy ID des erstellenden Benutzers
     *
     * @return self[] Liste der gefundenen Tickets
     */
    public static function findByCreator(PDO $pdo, int $createdBy): array
    {
        $rows = SimpleTools::exec_pdo_and_get_assoc(
            $pdo,
            'SELECT * FROM tickets WHERE created_by = ? ORDER BY created_at DESC',
            [$createdBy]
        );

        $tickets = [];

        foreach ($rows as $row) {
            $tickets[] = new self($pdo, $row);
        }

        return $tickets;
    }

    /**
     * Legt ein neues Ticket an oder speichert Änderungen an einem
     * bereits geladenen Ticket.
     *
     * @return self Dieses Ticket-Objekt
     *
     * @throws InvalidArgumentException Bei fehlenden Pflichtfeldern
     * @throws RuntimeException         Wenn ein Update kein Ticket betrifft
     */
    public function save(): self
    {
        $this->validate();

        if ($this->id === null) {
            SimpleTools::exec_pdo_statement(
                $this->pdo,
                'INSERT INTO tickets
                (title, description, created_by, assigned_to,
                                            category_id, status_id, priority_id, closed_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                                            [
                                                $this->title,
                                            $this->description,
                                            $this->createdBy,
                                            $this->assignedTo,
                                            $this->categoryId,
                                            $this->statusId,
                                            $this->priorityId,
                                            $this->closedAt
                                            ]
            );

            $this->id = (int) $this->pdo->lastInsertId();
        } else {
            $affectedRows = SimpleTools::exec_and_get_row_count(
                $this->pdo,
                'UPDATE tickets
                SET title = ?,
                description = ?,
                created_by = ?,
                assigned_to = ?,
                category_id = ?,
                status_id = ?,
                priority_id = ?,
                closed_at = ?
                WHERE id = ?',
                [
                    $this->title,
                    $this->description,
                    $this->createdBy,
                    $this->assignedTo,
                    $this->categoryId,
                    $this->statusId,
                    $this->priorityId,
                    $this->closedAt,
                    $this->id
                ]
            );

            // rowCount() kann bei unveränderten Werten 0 zurückgeben.
            // Deshalb wird geprüft, ob das Ticket tatsächlich existiert.
            if ($affectedRows === 0 && self::findById($this->pdo, $this->id) === null) {
                throw new RuntimeException(
                    'Das Ticket mit der ID ' . $this->id . ' wurde nicht gefunden.'
                );
            }
        }

        // Datenbankwerte wie created_at und updated_at ins Objekt übernehmen.
        if ($this->id !== null) {
            $savedTicket = self::findById($this->pdo, $this->id);

            if ($savedTicket !== null) {
                $this->fill($savedTicket->toArray());
            }
        }

        return $this;
    }

    /**
     * Löscht das Ticket aus der Datenbank.
     *
     * @return bool true, wenn ein Datensatz gelöscht wurde
     */
    public function delete(): bool
    {
        if ($this->id === null) {
            return false;
        }

        $deletedRows = SimpleTools::exec_and_get_row_count(
            $this->pdo,
            'DELETE FROM tickets WHERE id = ?',
            [$this->id]
        );

        if ($deletedRows > 0) {
            $this->id = null;
            return true;
        }

        return false;
    }

    /**
     * Gibt die Ticket-Daten mit Datenbank-Spaltennamen zurück.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'created_by' => $this->createdBy,
            'assigned_to' => $this->assignedTo,
            'category_id' => $this->categoryId,
            'status_id' => $this->statusId,
            'priority_id' => $this->priorityId,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'closed_at' => $this->closedAt
        ];
    }

    /**
     * Übernimmt bekannte Werte aus einem Array.
     *
     * Akzeptiert sowohl Datenbank-Schlüssel wie created_by als auch
     * PHP-Eigenschaftsnamen wie createdBy.
     *
     * @param array<string, mixed> $data
     */
    private function fill(array $data): void
    {
        $mapping = [
            'id' => 'id',
            'title' => 'title',
            'description' => 'description',
            'created_by' => 'createdBy',
            'createdBy' => 'createdBy',
            'assigned_to' => 'assignedTo',
            'assignedTo' => 'assignedTo',
            'category_id' => 'categoryId',
            'categoryId' => 'categoryId',
            'status_id' => 'statusId',
            'statusId' => 'statusId',
            'priority_id' => 'priorityId',
            'priorityId' => 'priorityId',
            'created_at' => 'createdAt',
            'createdAt' => 'createdAt',
            'updated_at' => 'updatedAt',
            'updatedAt' => 'updatedAt',
            'closed_at' => 'closedAt',
            'closedAt' => 'closedAt'
        ];

        foreach ($mapping as $key => $property) {
            if (!array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];

            if (in_array($property, [
                'id',
                'createdBy',
                'assignedTo',
                'categoryId',
                'statusId',
                'priorityId'
            ], true)) {
                $this->{$property} = $value === null ? null : (int) $value;
            } elseif ($value !== null) {
                $this->{$property} = (string) $value;
            } else {
                $this->{$property} = null;
            }
        }
    }

    /**
     * Prüft die für ein Ticket erforderlichen Werte.
     *
     * @throws InvalidArgumentException Wenn Pflichtwerte fehlen
     */
    private function validate(): void
    {
        if (trim($this->title) === '') {
            throw new InvalidArgumentException('Der Ticket-Titel darf nicht leer sein.');
        }

        if ($this->createdBy === null) {
            throw new InvalidArgumentException('createdBy muss gesetzt sein.');
        }

        if ($this->statusId === null) {
            throw new InvalidArgumentException('statusId muss gesetzt sein.');
        }

        if ($this->priorityId === null) {
            throw new InvalidArgumentException('priorityId muss gesetzt sein.');
        }
    }
}


/*
Beispiel für ein neues Ticket:

$ticket = new Ticket($pdo, [
'title' => 'Drucker funktioniert nicht',
'description' => 'Der Drucker im Büro lässt sich nicht erreichen.',
'created_by' => 12,
'status_id' => 1,
'priority_id' => 2
]);

$ticket->save();
*/
