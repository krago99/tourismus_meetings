# Eigenes Hosting mit Subdomain (meetings.mauthausentourismus.com)

Die App ist eine einzelne statische Datei (`index.html`) ohne Server-Logik. Jeder gewöhnliche Webserver kann sie ausliefern. Der Server dient nur der Auslieferung – die Daten bleiben wie gehabt im Browser jedes Nutzers (localStorage).

## 1. DNS-Eintrag setzen

Beim Provider der Domain `mauthausentourismus.com` einen Eintrag vom Typ **A** anlegen:

```
Typ: A
Name/Host: meetings
Wert/Ziel: <öffentliche IP-Adresse Ihres Servers>
TTL: 3600
```

Läuft der Server hinter Cloudflare, stattdessen einen **A-Record** (DNS-only, graue Wolke) oder einen **CNAME** auf den bestehenden Hostnamen anlegen.

## 2. Datei auf den Server legen

Verzeichnis anlegen und Datei hochladen (per SFTP/SCP, z. B. mit FileZilla oder WinSCP):

```bash
mkdir -p /var/www/meetings
# index.html in /var/www/meetings/ hochladen
chown -R www-data:www-data /var/www/meetings
```

Oder direkt vom Server heraus:

```bash
wget -O /var/www/meetings/index.html \
  https://raw.githubusercontent.com/krago99/tourismus_meetings/main/index.html
```

## 3a. Nginx-Konfiguration

`/etc/nginx/sites-available/meetings`:

```nginx
server {
    listen 80;
    server_name meetings.mauthausentourismus.com;
    root /var/www/meetings;
    index index.html;

    location / {
        try_files $uri $uri/ =404;
    }
}
```

Aktivieren und neu laden:

```bash
ln -s /etc/nginx/sites-available/meetings /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
```

## 3b. Apache-Konfiguration

`/etc/apache2/sites-available/meetings.conf`:

```apache
<VirtualHost *:80>
    ServerName meetings.mauthausentourismus.com
    DocumentRoot /var/www/meetings

    <Directory /var/www/meetings>
        Require all granted
    </Directory>
</VirtualHost>
```

Aktivieren und neu laden:

```bash
a2ensite meetings && a2enmod headers
apachectl configtest && systemctl reload apache2
```

Bei Managed Hosting (cPanel/Plesk/Confixx): Subdomain im Panel anlegen, Dokumenten-Stamm auf den Ordner zeigen lassen, `index.html` dort hochladen – fertig.

## 4. HTTPS-Zertifikat (empfohlen)

Mit Let's Encrypt (Certbot), für nginx:

```bash
apt install certbot python3-certbot-nginx
certbot --nginx -d meetings.mauthausentourismus.com
```

Für Apache: `certbot --apache -d meetings.mauthausentourismus.com`

Certbot richtet die automatische Weiterleitung auf HTTPS ein und erneuert das Zertifikat automatisch.

## 5. Aktualisierungen

Die App weiterentwickeln und auf dem Server aktualisieren:

```bash
wget -O /var/www/meetings/index.html \
  https://raw.githubusercontent.com/krago99/tourismus_meetings/main/index.html
```

## Hinweise

- **Daten liegen im Browser:** Jeder Browser hat seinen eigenen lokalen Speicher. Wer die Sitzungen erfasst (z. B. Anita), nutzt die App immer im selben Browser/Profil. Regelmäßig über *Archiv → Alle Daten sichern (JSON)* ein Backup ziehen.
- **Mehrere Nutzer mit gemeinsamen Daten** wären eine spätere Erweiterung mit Backend – bei Bedarf melden.
- Kein Tracking, keine Cookies, keine externen Abhängigkeiten – die Datei kann bedenkenlos intern betrieben werden.
