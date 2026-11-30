# Tourismus-Meetings

Online-App für Sitzungen im Tourismusvereinsbüro: Während der Sitzung werden Themen live im Dashboard erfasst (z. B. von Anita), anschließend wird daraus automatisch ein Sitzungsprotokoll erzeugt, das per E-Mail an die Teilnehmer versandt oder ausgedruckt werden kann.

## Funktionen

- **Mehrbenutzer mit Login** – zentrale Speicherung auf dem eigenen Webserver (PHP + SQLite, keine Installation nötig); Rollen: Admin, Sachbearbeitung, Leser
- **Live-Dashboard** – Tagesordnungspunkte, Notizen, Beschlüsse und Aufgaben während der Sitzung erfassen (automatisches Speichern)
- **Protokoll-Generator** – sauber formatiertes Sitzungsprotokoll aus den erfassten Themen
- **Versand** – E-Mail an alle Teilnehmer (Empfänger, Betreff und Protokolltext automatisch vorbereitet), Drucken/PDF-Export, Download als HTML-Datei
- **Archiv & Backup** – frühere Sitzungen aufrufen, als JSON sichern und wiederherstellen
- **Ohne Server nutzbar** – ohne `api.php` fällt die App automatisch in einen lokalen Einzelplatz-Modus (Speicherung im Browser) zurück

## Dateien

```
index.html     App-Oberfläche
api.php        Backend (Login, Benutzer, zentrale Datenhaltung)
data/          SQLite-Datenbank (automatisch angelegt, geschützt)
```

## Inbetriebnahme auf eigenem Webserver

Siehe [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) – Subdomain einrichten, Dateien hochladen, ersten Administrator anlegen. Ziel-Adresse z. B. `https://meetings.mauthausentourismus.com`.

## Sicherheit

- Passwörter werden als bcrypt-Hashes gespeichert
- Session-Cookies: HttpOnly, SameSite=Lax, Secure bei HTTPS
- Rollenprüfung serverseitig bei jeder Aktion
- Datenbankdatei liegt mit zufälligem Namen im geschützten Ordner `data/`
