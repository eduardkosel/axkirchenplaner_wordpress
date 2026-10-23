# Testbericht â€“ Kirchenplaner 1.0.4

PrÃ¼fdatum: 23. Oktober 2026. Lokale, getrennte WordPress-Testinstallationen unter Windows mit MySQL 5.7.24. WordPress-Debugmodus aktiviert.

## PHP-Matrix

Alle 222 PHP-Dateien wurden je Laufzeit auf Syntaxfehler und Deprecation-Meldungen geprÃ¼ft. ZusÃ¤tzlich wurden echte WordPress-Funktionen und HTTP-Anfragen an das Backend ausgefÃ¼hrt.

| PHP | WordPress | Syntax / Deprecations | Integration | Backend Ã¼ber HTTP |
| --- | --- | --- | --- | --- |
| 7.0.31 | 6.5.7 | bestanden | bestanden | bestanden |
| 7.1.23 | 6.5.7 | bestanden | bestanden | bestanden |
| 7.2.18 | 6.5.7 | bestanden | bestanden | bestanden |
| 7.3.19 | 6.5.7 | bestanden | bestanden | bestanden |
| 7.4.16 | 7.1.3 | bestanden | bestanden | bestanden |
| 8.0.1 | 7.1.3 | bestanden | bestanden | bestanden |
| 8.1.0 | 7.1.3 | bestanden | bestanden | bestanden |
| 8.2.14 | 7.1.3 | bestanden | bestanden | bestanden |
| 8.3.1 | 7.1.3 | bestanden | bestanden | bestanden |
| 8.4.27 | 7.1.3 | bestanden | bestanden | bestanden |
| 8.5.12 | 7.1.3 | bestanden | bestanden | bestanden |

## GeprÃ¼fte AblÃ¤ufe

- Plugin-Aktivierung und Registrierung von Post Type und Shortcode.
- Anmeldung, Ã–ffnen der Kirchenplaner-Liste, Einstellungsseite und Bearbeitungsmaske.
- Einstellungen speichern und erneut lesen; fehlende/ungÃ¼ltige Nonce und unberechtigten Abonnenten ablehnen.
- Kirchenplaner anlegen, Metadaten speichern und erneut Ã¶ffnen; stabile Kirchenplaner-ID und Shortcode-Spalte.
- Auswahllisten fÃ¼r Gemeinden, Kategorien, Zielgruppen und Orte mit festen API-Antworten.
- Fehlende/Ã¤ltere Metadaten, ungÃ¼ltige Shortcode-ID, Array statt einfachem URL-Parameter und Script-Zeichen im Suchtext.
- GÃ¼ltige API-Antwort, Netzwerkfehler, ungÃ¼ltiges JSON und HTTP 500.
- BrowserprÃ¼fung in Chromium/Edge mit PHP 8.5: Backend-Auswahlfelder, geladener Dateibaum, Speichern Ã¼ber die OberflÃ¤che, gerenderter Testtermin und Ã–ffnen des Detail-Modals; keine JavaScript-Ausnahmen.

## Grenzen

Die Tests verwendeten lokale API-Testdaten. Ein Abruf echter Termine aus einem Kundenkonto war ohne Zugangsdaten nicht mÃ¶glich. Die Browser-Darstellung wurde mit den mitgelieferten Standardthemes Twenty Twenty-Four beziehungsweise Twenty Twenty-Five und Bootstrap 3 geprÃ¼ft; individuelle Themes, kundenspezifische Templates, weitere Plugins und sÃ¤mtliche mÃ¶glichen Filterkombinationen sind damit nicht abgedeckt.

PHP 7.0â€“7.3 wurde mit WordPress 6.5.7 geprÃ¼ft, da die aktuelle WordPress-Version diese PHP-Zweige nicht unterstÃ¼tzt. Die Matrix ist keine Aussage Ã¼ber nicht unterstÃ¼tzte Kombinationen von WordPress und PHP. Siehe [WordPress-KompatibilitÃ¤tstabelle](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/).

Die ausfÃ¼hrbaren Tests und Hinweise zur Wiederholung stehen in [tests/](tests/README.md). Die maschinenlesbare Matrix steht in [tests/results.json](tests/results.json).
