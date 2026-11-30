# Eigenes Hosting: meetings.mauthausentourismus.com (Mehrbenutzer)

Die App besteht aus drei Teilen und läuft auf jedem Webhosting-Paket mit PHP 8+ (z. B. das vorhandene Paket mit PHP 8.5, SSL und SSH/SFTP):

| Datei | Zweck |
|---|---|
| `index.html` | Die App (Oberfläche) |
| `api.php` | Backend: Login, Benutzer, zentrale Speicherung |
| `data/` | Wird automatisch angelegt – SQLite-Datenbank, über `.htaccess` geschützt |

Alle Daten liegen **zentral auf dem Server**: Jeder angemeldete Benutzer sieht dieselben Sitzungen, und Änderungen (z. B. durch Anita) sind für alle sofort sichtbar.

## 1. Subdomain anlegen

Im Hosting-Panel (oder beim Domain-Provider) die Subdomain anlegen:

```
Subdomain: meetings.mauthausentourismus.com
Ziel:       eigener Ordner im Webspace, z. B. /meetings
SSL:        Let's-Encrypt-Zertifikat aktivieren (im Panel meist ein Klick)
```

DNS (falls manuell): `A`-Record `meetings` → IP-Adresse des Servers.

## 2. Dateien hochladen

Per SFTP/SSH die drei Dateien in den Ordner der Subdomain laden:

```
index.html
api.php
data/.htaccess     (Ordner mit hochladen – verhindert direkten Zugriff auf die Datenbank)
```

Oder per SSH direkt vom Server:

```bash
mkdir -p ~/meetings/data
cd ~/meetings
wget https://raw.githubusercontent.com/krago99/tourismus_meetings/main/index.html
wget https://raw.githubusercontent.com/krago99/tourismus_meetings/main/api.php
wget -O data/.htaccess https://raw.githubusercontent.com/krago99/tourismus_meetings/main/data/.htaccess
```

Die App braucht **keine Datenbank-Anlegung, keine .env, keine Installation** – beim ersten Aufruf erstellt `api.php` die SQLite-Datenbank selbst.

## 3. Erste Einrichtung (einmalig)

1. `https://meetings.mauthausentourismus.com` im Browser öffnen
2. Der Einrichtungsdialog erscheint: **ersten Administrator anlegen** (z. B. Benutzername `anita`, sicheres Passwort min. 8 Zeichen)
3. Danach unter **Einstellungen** Vereinsname und Teilnehmerliste (mit E-Mails) pflegen
4. Weitere Benutzer unter **Benutzer** anlegen

## 4. Benutzer & Rollen

| Rolle | Rechte |
|---|---|
| **Admin** | Alles: Sitzungen, Einstellungen, Teilnehmer, Benutzerverwaltung |
| **Sachbearbeitung** | Sitzungen erfassen, Protokolle erstellen und versenden |
| **Leser** | Protokolle und Archiv ansehen (z. B. für Geschäftsführung) |

Anmeldung erfolgt im Browser; die Sitzung bleibt angemeldet, bis man sich abmeldet.

## 5. HTTPS

Bei den meisten deutschen Hostern ist ein kostenloses Let's-Encrypt-Zertifikat im Panel aktivierbar (für die Subdomain). Falls Certbot per SSH genutzt wird:

```bash
certbot --apache -d meetings.mauthausentourismus.com   # Apache
certbot --nginx  -d meetings.mauthausentourismus.com   # Nginx
```

## 6. Aktualisierungen

Neue Version der App aufspielen (Datenbank bleibt unberührt):

```bash
cd ~/meetings
wget https://raw.githubusercontent.com/krago99/tourismus_meetings/main/index.html
wget https://raw.githubusercontent.com/krago99/tourismus_meetings/main/api.php
```

## 7. Backup

- **App-seitig:** Archiv → „Alle Daten sichern (JSON)“ – enthält alle Sitzungen und Einstellungen; Import stellt alles wieder her.
- **Server-seitig:** einfach die Datei `data/meetings_<zufall>.db` sichern (z. B. per Cronjob kopieren).

## Hinweise

- E-Mail-Versand: Der Button „Per E-Mail an Teilnehmer“ öffnet das Mailprogramm des jeweiligen Benutzers mit fertigem Empfänger-/Betreff-/Text-Entwurf – so bleibt der Versand im Namen des Mitarbeiters und es ist kein Mailserver-Setup nötig.
- Datenschutz: Daten liegen auf dem eigenen Hosting (deutsches Rechenzentrum), Passwörter sind gehasht (bcrypt), die Datenbankdatei ist durch `.htaccess` und einen zufälligen Dateinamen geschützt.
- Keine externen Dienste, keine Cookies von Drittanbietern.
