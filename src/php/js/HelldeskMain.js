    class HelldeskMain {
    static allTickets = [];
    static selectedTicketId = null;

    static $(id) {
        return document.getElementById(id);
    }

    static escapeHtml(value) {
        const replacements = {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        };

        return String(value ?? "").replace(/[&<>"']/g, character => replacements[character]);
    }

    static getTicketId(ticket) {
        return String(ticket.id ?? ticket.ticket_id ?? "");
    }

    static getStatus(ticket) {
        return ticket.status_name
        ?? ticket.status
        ?? ticket.status_id
        ?? "Unbekannt";
    }

    static getTimestamp(ticket) {
        const date = new Date(String(ticket.created_at ?? "").replace(" ", "T"));
        return Number.isNaN(date.getTime()) ? 0 : date.getTime();
    }

    static formatValue(value) {
        if (value === null || value === undefined || value === "") {
            return "–";
        }

        if (typeof value === "object") {
            return JSON.stringify(value, null, 2);
        }

        return String(value);
    }

    static isOwnTicket(ticket) {
        const user = this.$("userId").value.trim().toLowerCase();
        if (!user) return false;

        const creator = String(ticket.created_by ?? "").toLowerCase();
        const assignee = String(ticket.assigned_to ?? "").toLowerCase();

        return creator === user || assignee === user;
    }

    static getVisibleTickets() {
        const mode = this.$("ticketFilter").value;
        const tickets = mode === "own"
        ? this.allTickets.filter(ticket => this.isOwnTicket(ticket))
        : this.allTickets;

        return tickets.slice().sort((a, b) => this.getTimestamp(b) - this.getTimestamp(a));
    }

    static showMessage(text, isError = false) {
        const message = this.$("message");
        message.textContent = text;
        message.className = "message" + (isError ? " error" : "");
        message.hidden = !text;
    }

    static renderList() {
        const tickets = this.getVisibleTickets();
        const ticketList = this.$("ticketList");

        this.$("ticketCount").textContent =
        `${tickets.length} ${tickets.length === 1 ? "Ticket" : "Tickets"}`;

        if (!tickets.length) {
            ticketList.innerHTML =
            '<div class="empty">Keine passenden Tickets gefunden.</div>';
        return;
        }

        ticketList.innerHTML = tickets.map(ticket => {
            const id = this.getTicketId(ticket);
            const selected = id === String(this.selectedTicketId);
            const status = String(this.getStatus(ticket)).toLowerCase();
            const ownBadge = this.isOwnTicket(ticket)
            ? '<span class="own-badge">Eigenes</span>'
            : "";

            return `
            <article class="ticket-row${selected ? " selected" : ""}">
            <span class="ticket-id">#${this.escapeHtml(id || "–")}</span>
            <div class="ticket-title-cell">
            <button
            class="title-button"
            type="button"
            data-ticket-id="${this.escapeHtml(id)}"
            aria-pressed="${selected}"
            >${this.escapeHtml(ticket.title || "(ohne Titel)")}</button>
            ${ownBadge}
            </div>
            <span class="ticket-creator" title="${this.escapeHtml(ticket.created_by || "–")}">
            ${this.escapeHtml(ticket.created_by || "–")}
            </span>
            <span class="status-badge" data-status="${this.escapeHtml(status)}">
            ${this.escapeHtml(this.getStatus(ticket))}
            </span>
            </article>
            `;
        }).join("");

        ticketList.querySelectorAll(".title-button").forEach(button => {
            button.addEventListener("click", () => {
                this.selectTicket(button.dataset.ticketId);
            });
        });
    }

    static renderDetails(ticket) {
        if (!ticket) {
            this.$("detailHint").textContent = "Kein Ticket ausgewählt";
            this.$("ticketDetails").innerHTML = `
            <div class="empty">
            Wähle links einen Titel aus, um die Ticketdetails anzuzeigen.
            </div>
            `;
            return;
        }

        this.$("detailHint").textContent = `Ticket #${this.getTicketId(ticket)}`;

        const knownFields = [
            ["Titel", "title"],
            ["Beschreibung", "description"],
            ["Ersteller", "created_by"],
            ["Zugewiesen an", "assigned_to"],
            ["Status", "status_name"],
            ["Status-ID", "status_id"],
            ["Priorität", "priority_name"],
            ["Prioritäts-ID", "priority_id"],
            ["Raum", "room"],
            ["Kategorie", "category_name"],
            ["Kategorie-ID", "category_id"],
            ["Erstellt am", "created_at"],
            ["Aktualisiert am", "updated_at"]
        ];

        const displayedKeys = new Set(["id", "ticket_id"]);

        const fields = knownFields
        .filter(([, key]) => ticket[key] !== undefined && ticket[key] !== null)
        .map(([label, key]) => {
            displayedKeys.add(key);
            return { label, value: ticket[key] };
        });

        for (const [key, value] of Object.entries(ticket)) {
            if (!displayedKeys.has(key)) {
                fields.push({ label: key, value });
            }
        }

        this.$("ticketDetails").innerHTML = `
        <h3 class="detail-title">${this.escapeHtml(ticket.title || "(ohne Titel)")}</h3>
        <p class="detail-id">Ticket #${this.escapeHtml(this.getTicketId(ticket) || "–")}</p>
        <dl class="detail-fields">
        ${fields.map(({ label, value }) => `
        <div class="detail-field">
        <dt>${this.escapeHtml(label)}</dt>
        <dd>${this.escapeHtml(this.formatValue(value))}</dd>
        </div>
        `).join("")}
        </dl>
        `;
    }

    static selectTicket(id) {
        this.selectedTicketId = String(id);

        const ticket = this.allTickets.find(
            item => this.getTicketId(item) === this.selectedTicketId
        );

        this.renderList();
        this.renderDetails(ticket);
    }

    static normalizeTickets(data) {
        let result = data;

        if (typeof result === "string") {
            result = JSON.parse(result);
        }

        if (result && !Array.isArray(result) && Array.isArray(result.result)) {
            result = result.result;
        }

        if (result && !Array.isArray(result) && Array.isArray(result.tickets)) {
            result = result.tickets;
        }

        if (!Array.isArray(result)) {
            throw new Error(
                "Die Serverantwort enthält kein Ticket-Array. Prüfe den API-Endpunkt."
            );
        }

        return result;
    }

    static async loadTickets() {
        const endpoint = this.$("endpoint").value.trim();

        if (!endpoint) {
            this.showMessage("Bitte trage zuerst den API-Endpunkt ein.", true);
            this.$("endpoint").focus();
            return;
        }

        const button = this.$("loadButton");
        button.disabled = true;
        button.textContent = "Lädt …";
        this.showMessage("");

        try {
            const response = await fetch(endpoint, {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: new URLSearchParams({ cmd: "get_all_tickets" })
            });

            if (!response.ok) {
                throw new Error(`Serverantwort: HTTP ${response.status}`);
            }

            const text = await response.text();
            let data;

            try {
                data = JSON.parse(text);
            } catch {
                throw new Error("Der Server hat kein gültiges JSON zurückgegeben.");
            }

            this.allTickets = this.normalizeTickets(data)
            .slice()
            .sort((a, b) => this.getTimestamp(b) - this.getTimestamp(a));

            if (
                this.selectedTicketId &&
                !this.allTickets.some(
                    ticket => this.getTicketId(ticket) === this.selectedTicketId
                )
            ) {
                this.selectedTicketId = null;
            }

            this.renderList();

            const selected = this.allTickets.find(
                ticket => this.getTicketId(ticket) === this.selectedTicketId
            );
            this.renderDetails(selected || null);

            this.showMessage(`${this.allTickets.length} Tickets geladen.`);
        } catch (error) {
            this.showMessage(
                error.message || "Tickets konnten nicht geladen werden.",
                true
            );
        } finally {
            button.disabled = false;
            button.textContent = "Tickets laden";
        }
    }

    static init() {
        this.$("loadButton").addEventListener("click", () => this.loadTickets());
        this.$("ticketFilter").addEventListener("change", () => this.renderList());
        this.$("userId").addEventListener("input", () => this.renderList());
    }
}

HelldeskMain.init();
