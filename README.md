# Kirchenplaner für WordPress

Zeigt Termine aus [portal.kirchenplaner.de](https://www.portal.kirchenplaner.de) über den Shortcode `[kirchenplaner id="1"]` an.

**[Downloads und veröffentlichte Versionen auf der Releases-Seite](https://github.com/eduardkosel/axkirchenplaner_wordpress/releases)**

## Installation

1. Das installierbare ZIP `kirchenplaner-1.0.4.zip` von der [Releases-Seite](https://github.com/eduardkosel/axkirchenplaner_wordpress/releases) herunterladen.
2. In WordPress unter **Plugins → Installieren → Plugin hochladen** installieren und aktivieren.
3. Unter **Kirchenplaner → Einstellungen** API-Schlüssel und API-URL eintragen.
4. Einen Kirchenplaner anlegen und seinen Shortcode in eine Seite einfügen.

Für ein manuelles Update den Ordner `kirchenplaner` nach `wp-content/plugins/` kopieren. Die bestehenden Optionen, Kirchenplaner-Konfigurationen und Shortcodes werden weiterverwendet.

## PHP- und WordPress-Kompatibilität

Version **1.0.4** wurde unter allen PHP-Zweigen von **7.0 bis 8.5** getestet. PHP 7.0–7.3 wurde mit WordPress 6.5.7 und PHP 7.4–8.5 mit WordPress 7.1.3 geprüft. Die WordPress-Version selbst muss die gewählte PHP-Version unterstützen; siehe [offizielle Kompatibilitätstabelle](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/).

Der [Testbericht](TESTBERICHT.md) enthält die genauen Versionen, Prüfumfänge und Grenzen. Die Live-Verbindung zu einem Kundenkonto wurde mangels API-Zugangsdaten nicht geprüft; für die automatischen Tests wurden feste API-Antworten verwendet.

## Änderungen in 1.0.4

- PHP-8-TypeErrors und veraltete Konstrukte im mitgelieferten Admin Page Framework korrigiert, einschließlich PHP 8.5.
- Fehlende Metadaten und leere oder ungültige API-Antworten führen nicht mehr zu PHP-Abbrüchen.
- API-Abrufe verwenden die WordPress-HTTP-Schnittstelle, TLS-Prüfung, Zeitlimit und einen Cache von fünf Minuten.
- Speichern der Einstellungen mit Berechtigungsprüfung und Nonce abgesichert.
- Frontend-Konfiguration sicher als JSON ausgegeben; Suchparameter für Zielgruppe, Ort und Gemeinde korrigiert.
- Abhängigkeiten der JavaScript-Dateien und Template- sowie Backend-Asset-URLs korrigiert.

## Entwicklung und Tests

Der Plugin-Code liegt in `kirchenplaner/`, die Tests in `tests/`. Hinweise zur Wiederholung stehen in [tests/README.md](tests/README.md). Lokale WordPress-Installationen, Datenbanken und Laufzeitumgebungen sind nicht Teil des Plugin-Pakets.

Die Lizenzhinweise der mitgelieferten Bibliotheken bleiben in ihren jeweiligen Verzeichnissen erhalten.
