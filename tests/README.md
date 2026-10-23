# Tests wiederholen

Diese Tests verändern Einstellungen und legen Inhalte und einen Testbenutzer an. Dafür eine eigene lokale WordPress-Installation mit einer eigenen Testdatenbank verwenden.

1. Das Plugin nach `wp-content/plugins/kirchenplaner/` kopieren und aktivieren.
2. `wp-fixtures.php` als `wp-content/mu-plugins/kp-test.php` in die Testinstallation kopieren. Diese Datei liefert feste Kirchenplaner-Antworten und simuliert API-Ausfälle. Sie gehört nicht auf eine produktive Website.
3. `WP_DEBUG` aktivieren. Administrator `kp_test` mit Passwort `LocalTest-Only-2026` anlegen oder die Umgebungsvariablen `KP_USER` und `KP_PASSWORD` setzen.
4. `KP_WP_ROOT` auf den absoluten WordPress-Pfad setzen und `php tests/wp-integration.php` ausführen. Die Ausgabe enthält die ID der angelegten Testseite. Das Skript prüft Shortcodes, alte und fehlende Metadaten, sichere JSON-Ausgabe und vier API-Antwortfälle.
5. Einen lokalen Webserver starten. `KP_BASE` auf dessen URL setzen. Mit Python und `beautifulsoup4` den Test `python tests/http-smoke.py` ausführen. Dieser testet Anmelden, Einstellungen, Nonce-Prüfung, Anlegen/Speichern/Öffnen eines Kirchenplaners und die Berechtigungsprüfung für Abonnenten.
6. Für den Browsertest Playwright und Chromium installieren. Optional `KP_BROWSER` auf einen vorhandenen Chromium-/Edge-Pfad setzen. `KP_PAGE_ID` auf die zuvor ausgegebene Seiten-ID setzen und `node tests/browser-smoke.cjs` ausführen. Geprüft werden Backend-Auswahlfelder, Dateibaum-Script, Einstellungen, Terminliste, Suchanfrage, Zurücksetzen und Detail-Modal. Die Darstellung wird mit Bootstrap 3 geprüft.

Die HTTP- und Browsertests akzeptieren nur `localhost` und `127.0.0.1` als Ziel. API-Schlüssel und Passwörter in den Tests sind reine lokale Testwerte.

Für eine PHP-Matrix dieselben Tests mit jeder PHP-Laufzeit ausführen. PHP 7.0–7.3 benötigt eine passende ältere WordPress-Version, zum Beispiel die geprüfte Version 6.5.7. PHP 7.4–8.5 wurde mit WordPress 7.1.3 geprüft. Zusätzlich alle Plugin-PHP-Dateien mit `php -n -l DATEI` prüfen und auch Deprecation-Meldungen als Fehler behandeln.
