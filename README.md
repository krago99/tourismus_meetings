# Tourismus-Meetings

Online-App für Sitzungen im Tourismusvereinsbüro: Während der Sitzung werden Themen live im Dashboard erfasst (z. B. von Anita), anschließend wird daraus automatisch ein Sitzungsprotokoll erzeugt, das per E-Mail an die Teilnehmer versandt oder ausgedruckt werden kann.

## Funktionen

- **Live-Dashboard** – Tagesordnungspunkte, Notizen, Beschlüsse und Aufgaben während der Sitzung erfassen (automatisches Speichern im Browser)
- **Protokoll-Generator** – sauber formatiertes Sitzungsprotokoll aus den erfassten Themen
- **Versand** – E-Mail an alle Teilnehmer (Empfänger, Betreff und Protokolltext automatisch vorbereitet), Drucken/PDF-Export, Download als HTML-Datei
- **Archiv** – frühere Sitzungen aufrufen, als JSON sichern und wiederherstellen

## Nutzung

Die App besteht aus einer einzigen Datei (`index.html`) und benötigt keinen Server. Einfach im Browser öffnen.

### Empfohlen: GitHub Pages aktivieren (feste Webadresse)

1. Auf GitHub im Repository **Settings → Pages** öffnen
2. Unter **Build and deployment → Source** „Deploy from a branch“ wählen
3. Branch `main`, Ordner `/ (root)` auswählen und **Save** klicken
4. Nach kurzer Zeit ist die App unter `https://krago99.github.io/tourismus_meetings/` erreichbar

Alle Daten bleiben lokal im jeweiligen Browser gespeichert (kein Server, keine Übertragung persönlicher Daten).
