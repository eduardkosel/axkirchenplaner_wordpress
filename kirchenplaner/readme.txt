=== Kirchenplaner ===
Contributors: axi.st
Requires at least: 6.5
Requires PHP: 7.0
Stable tag: 1.0.4

Zeigt Termine aus portal.kirchenplaner.de in WordPress an.

== Installation ==

1. Den Ordner kirchenplaner nach wp-content/plugins/ hochladen und aktivieren.
2. Unter Kirchenplaner > Einstellungen API-Schlüssel und API-URL eintragen.
3. Einen Kirchenplaner anlegen und den angezeigten Shortcode in eine Seite einfügen.

Bestehende Einstellungen, Post Types, Metadaten und Shortcodes bleiben erhalten.

== Kompatibilität ==

Plugin-Code für PHP 7.0 bis 8.5. Die WordPress-Version muss zur verwendeten
PHP-Version passen. PHP 7.0 bis 7.3 wurde mit WordPress 6.5.7 geprüft;
PHP 7.4 bis 8.5 mit WordPress 7.1.3. Details im TESTBERICHT.md des Projekts.

== Changelog ==

= 1.0.4 =
* PHP-8-TypeErrors, Null-Warnungen und veraltete Konstrukte im mitgelieferten
  Admin Page Framework behoben, einschließlich PHP-8.5-Casts.
* Fehlende und ältere Metadaten erhalten sichere Standardwerte.
* API-Abrufe über die WordPress-HTTP-Schnittstelle mit Timeout, aktivierter
  TLS-Prüfung und fünf Minuten Cache; ungültige Antworten führen nicht zum Absturz.
* Einstellungen gegen unberechtigtes Speichern und CSRF abgesichert.
* JavaScript-Konfiguration als sicher kodiertes JSON ausgegeben.
* Suchparameter für Zielgruppe, Ort und Gemeinde wieder korrekt ausgegeben.
* Script-Abhängigkeiten und Plugin-URLs für Templates und Modal korrigiert.
