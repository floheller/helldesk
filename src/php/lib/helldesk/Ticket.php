<?php

namespace OCA\LehrerZimmerOnline\helldesk;

use InvalidArgumentException;
use OCA\LehrerZimmerOnline\core\tools\SimpleTools;
use PDO;
use RuntimeException;

class Ticket
{
    private PDO $pdo;

    public ?int $id = null;
    public string $title = '';
    public ?string $room = null;
    public string $description = '';

    /**
     * Entsprechend dem Datenbankschema VARCHAR(20).
     */
    public ?string $createdBy = null;
    public ?string $assignedTo = null;

    public ?int $categoryId = null;
    public ?int $statusId = null;
    public ?int $priorityId = null;

    public ?string $createdAt = null;
    public ?string $updatedAt = null;
    public ?string $closedAt = null;

    /**
     * @param PDO $pdo
     * @param array<string, mixed> $data
     */
    public function __construct(PDO $pdo, array $data = [])
    {
        $this->pdo = $pdo;
        $this->fill($data);
    }

    public static function findById(PDO $pdo, int $id): ?self
    {
        $row = SimpleTools::exec_pdo_and_get_first_line(
            $pdo,
            'SELECT * FROM tickets WHERE id = ?',
            [$id]
        );

        return $row === null ? null : new self($pdo, $row);
    }

    /**
     * @return self[]
     */
    public static function findByCreator(PDO $pdo, string $createdBy): array
    {
        $rows = SimpleTools::exec_pdo_and_get_assoc(
            $pdo,
            'SELECT * FROM tickets
            WHERE created_by = ?
            ORDER BY created_at DESC',
            [$createdBy]
        );

        $tickets = [];

        foreach ($rows as $row) {
            $tickets[] = new self($pdo, $row);
        }

        return $tickets;
    }

    /**
     * Legt ein Ticket an oder aktualisiert ein bestehendes Ticket.
     */
    public function save(): self
    {
        $this->validate();

        if ($this->id === null) {
            SimpleTools::exec_pdo_statement(
                $this->pdo,
                'INSERT INTO tickets (
                    title,
                    room,
                    description,
                    created_by,
                    assigned_to,
                    category_id,
                    status_id,
                    priority_id,
                    closed_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                                            [
                                                $this->title,
                                            $this->room,
                                            $this->description,
                                            $this->createdBy,
                                            $this->assignedTo,
                                            $this->categoryId,
                                            $this->statusId,
                                            $this->priorityId,
                                            $this->closedAt,
                                            ]
            );

            $this->id = (int) $this->pdo->lastInsertId();
        } else {
            $affectedRows = SimpleTools::exec_and_get_row_count(
                $this->pdo,
                'UPDATE tickets SET
                title = ?,
                room = ?,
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
                    $this->room,
                    $this->description,
                    $this->createdBy,
                    $this->assignedTo,
                    $this->categoryId,
                    $this->statusId,
                    $this->priorityId,
                    $this->closedAt,
                    $this->id,
                ]
            );

            if (
                $affectedRows === 0
                && self::findById($this->pdo, $this->id) === null
            ) {
                throw new RuntimeException(
                    'Das Ticket mit der ID ' . $this->id . ' wurde nicht gefunden.'
                );
            }
        }

        $savedTicket = self::findById($this->pdo, $this->id);

        if ($savedTicket !== null) {
            $this->fill($savedTicket->toArray());
        }

        return $this;
    }

    /**
     * Löscht das Ticket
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
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'room' => $this->room,
            'description' => $this->description,
            'created_by' => $this->createdBy,
            'assigned_to' => $this->assignedTo,
            'category_id' => $this->categoryId,
            'status_id' => $this->statusId,
            'priority_id' => $this->priorityId,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'closed_at' => $this->closedAt,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function fill(array $data): void
    {
        if (array_key_exists('id', $data)) {
            $this->id = $data['id'] === null ? null : (int) $data['id'];
        }

        if (array_key_exists('title', $data)) {
            $this->title = (string) $data['title'];
        }

        if (array_key_exists('room', $data)) {
            $this->room = $data['room'] === null
            ? null
            : (string) $data['room'];
        }

        if (array_key_exists('description', $data)) {
            $this->description = (string) $data['description'];
        }

        $this->createdBy = $this->getStringValue(
            $data,
            'created_by',
            'createdBy',
            $this->createdBy
        );

        $this->assignedTo = $this->getStringValue(
            $data,
            'assigned_to',
            'assignedTo',
            $this->assignedTo
        );

        $this->categoryId = $this->getIntValue(
            $data,
            'category_id',
            'categoryId',
            $this->categoryId
        );

        $this->statusId = $this->getIntValue(
            $data,
            'status_id',
            'statusId',
            $this->statusId
        );

        $this->priorityId = $this->getIntValue(
            $data,
            'priority_id',
            'priorityId',
            $this->priorityId
        );

        $this->createdAt = $this->getNullableStringValue(
            $data,
            'created_at',
            'createdAt',
            $this->createdAt
        );

        $this->updatedAt = $this->getNullableStringValue(
            $data,
            'updated_at',
            'updatedAt',
            $this->updatedAt
        );

        $this->closedAt = $this->getNullableStringValue(
            $data,
            'closed_at',
            'closedAt',
            $this->closedAt
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function getStringValue(
        array $data,
        string $databaseKey,
        string $propertyKey,
        ?string $currentValue
    ): ?string {
        if (array_key_exists($databaseKey, $data)) {
            return $data[$databaseKey] === null
            ? null
            : (string) $data[$databaseKey];
        }

        if (array_key_exists($propertyKey, $data)) {
            return $data[$propertyKey] === null
            ? null
            : (string) $data[$propertyKey];
        }

        return $currentValue;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function getNullableStringValue(
        array $data,
        string $databaseKey,
        string $propertyKey,
        ?string $currentValue
    ): ?string {
        return $this->getStringValue(
            $data,
            $databaseKey,
            $propertyKey,
            $currentValue
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function getIntValue(
        array $data,
        string $databaseKey,
        string $propertyKey,
        ?int $currentValue
    ): ?int {
        if (array_key_exists($databaseKey, $data)) {
            return $data[$databaseKey] === null
            ? null
            : (int) $data[$databaseKey];
        }

        if (array_key_exists($propertyKey, $data)) {
            return $data[$propertyKey] === null
            ? null
            : (int) $data[$propertyKey];
        }

        return $currentValue;
    }

    /**
     * Prüft nach, ob das das Ticket valide ist (alle notwendigen Angaben besitzt).
     */

    private function validate(): void
    {
        if (trim($this->title) === '') {
            throw new InvalidArgumentException(
                'Der Ticket-Titel darf nicht leer sein.'
            );
        }

        if (trim($this->description) === '') {
            throw new InvalidArgumentException(
                'Die Ticket-Beschreibung darf nicht leer sein.'
            );
        }

        if ($this->createdBy === null || trim($this->createdBy) === '') {
            throw new InvalidArgumentException(
                'createdBy muss gesetzt sein.'
            );
        }

        if ($this->assignedTo === null || trim($this->assignedTo) === '') {
            throw new InvalidArgumentException(
                'assignedTo muss gesetzt sein.'
            );
        }



        if ($this->statusId === null || $this->statusId <= 0) {
            throw new InvalidArgumentException(
                'statusId muss eine positive ID sein.'
            );
        }

        if ($this->priorityId === null || $this->priorityId <= 0) {
            throw new InvalidArgumentException(
                'priorityId muss eine positive ID sein.'
            );
        }
    }
}
