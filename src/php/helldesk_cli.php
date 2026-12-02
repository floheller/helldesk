<?php

class CliMenu
{
    private string $title = 'Hauptmenü';

    /**
     * Menüpunkte direkt in der Klasse. Diese füllen jeweils $_REQUEST und rufen index.php auf. Von dort wird an den HelldeskController weiter navigiert
     * und der entsprechende Request bearbeitet.
     */
    private array $menuItems = [
        1 => 'Tickets anzeigen',
        2 => 'Ticket hinzufügen',
        3 => 'Ticket ändern',
        4 => 'Ticket löschen'
    ];

    public function run(): void
    {
        while (true) {
            $this->displayMenu();

            $input = trim((string) readline('Auswahl: '));

            if (strtolower($input) === 'q') {
                echo "Programm beendet.\n";
                break;
            }

            if (!ctype_digit($input)) {
                echo "Bitte eine gültige Nummer eingeben.\n\n";
                continue;
            }

            $selection = (int) $input;

            if (!isset($this->menuItems[$selection])) {
                echo "Diese Auswahl gibt es nicht.\n\n";
                continue;
            }

            $this->executeStep($selection);

            echo "\n";
            readline('Weiter mit Enter ...');
            echo "\n";
        }
    }

    private function displayMenu(): void
    {
        echo "==============================\n";
        echo $this->title . "\n";
        echo "==============================\n";

        foreach ($this->menuItems as $number => $label) {
            echo sprintf("%d) %s\n", $number, $label);
        }

        echo "q) Beenden\n\n";
    }

    private function executeStep(int $selection): void
    {
        switch ($selection) {
            case 1:
                $this->ticketsAnzeigen();
                break;

            case 2:
                $this->createTicket();
                break;

            case 3:
                $this->openSettings();
                break;
            case 4:
                $this->removeTicket();
                break;
        }
    }
    /**
     *   [id] => 1
     [ title] => 4 S*chulaufgaben fertig korrigieren
     [room] => -
     [description] => 4 Schulaufgaben sind noch fertig zu korrigieren
     [created_by] => hel
     [assigned_to] => hel
     [category_id] => 1
     [status_id] => 1
     [priority_id] => 1
     [created_at] => 2026-11-10 16:17:17
     [updated_at] => 2026-11-10 16:17:17
     [closed_at] =>
     */



    private function ticketsAnzeigen(): void
    {
        // Request für den Dispatcher vorbereiten
        $_REQUEST = ['cli'=>1,'cmd' => 'get_all_tickets'];
        // Führt den Request über den vorhandenen Einstiegspunkt aus
        require __DIR__ . '/index.php';
        foreach($_REQUEST['result'] as $ticket)
            print("Ticket #".$ticket['id'].": Titel: ".$ticket['title']."\tRaum:".$ticket['room']."\tBeschr.:".$ticket['description']."\tStatus:".$ticket['status_id']."\n");
    }

    private function createTicket(): void
    {
        $readRequired = static function (string $prompt): string {
            while (true) {
                $value = trim((string) readline($prompt));
                if ($value !== '') {
                    return $value;
                }
                echo "Dieses Feld darf nicht leer sein.\n";
            }
        };

        $readPositiveInt = static function (
            string $prompt,
            int $default
        ): int {
            while (true) {
                $value = trim((string) readline($prompt));

                if ($value === '') {
                    return $default;
                }

                if (ctype_digit($value) && (int) $value > 0) {
                    return (int) $value;
                }

                echo "Bitte eine positive Zahl eingeben.\n";
            }
        };

        $title = $readRequired('Titel: ');
        $room = trim((string) readline('Raum (optional): '));
        $description = $readRequired('Beschreibung: ');

        $categoryInput = trim(
            (string) readline('Kategorie-ID (optional, Enter zum Überspringen): ')
        );

        if ($categoryInput !== '' &&
            (!ctype_digit($categoryInput) || (int) $categoryInput <= 0)) {
            echo "Ungültige Kategorie-ID; das Ticket wurde nicht angelegt.\n";
        return;
            }

            $assignedTo = trim(
                (string) readline('Zugewiesen an [hel]: ')
            );
            if ($assignedTo === '') {
                $assignedTo = 'hel';
            }

            $statusId = $readPositiveInt('Status-ID [1]: ', 1);
            $priorityId = $readPositiveInt('Prioritäts-ID [1]: ', 1);

            $_REQUEST = [
                'cli' => 1,
                'cmd' => 'create_ticket',
                'title' => $title,
                'room' => $room,
                'description' => $description,
                'created_by' => 'hel',
                'assigned_to' => $assignedTo,
                'category_id' => $categoryInput === '' ? null : (int) $categoryInput,
                'status_id' => $statusId,
                'priority_id' => $priorityId,
            ];

            require __DIR__ . '/index.php';

            $ticket = $_REQUEST['result'] ?? null;
            if (is_object($ticket) && isset($ticket->id)) {
                echo "Ticket #{$ticket->id} wurde angelegt.\n";
            } else {
                echo "Der Ticket-Request wurde ausgeführt.\n";
            }
    }

    private function openSettings(): void
    {
        echo "Einstellungen wurden geöffnet.\n";
    }

    private function removeTicket(): void
    {
        $input = trim((string) readline('ID des zu löschenden Tickets: '));
        if ($input === '' || !ctype_digit($input) || (int) $input <= 0) {
            echo "Bitte eine gültige positive Ticket-ID eingeben.\n";
            return;
        }

        $id = (int) $input;
        $confirmation = strtolower(trim(
            (string) readline("Ticket #{$id} wirklich löschen? (j/N): ")
        ));

        if ($confirmation !== 'j') {
            echo "Löschen abgebrochen.\n";
            return;
        }

        $_REQUEST = ['cmd' => 'remove_ticket','id'  => $id];
        require __DIR__ . '/index.php';

    }

}

$menu = new CliMenu();
$menu->run();
