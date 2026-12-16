=== Media Usage Checker ===
Contributors: michelechesi
Tags: medien, ungenutzte medien, aufräumen, mediathek, quarantäne
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Listet nicht angehängte Medien, zeigt, wo sie noch verwendet werden, und verschiebt ungenutzte Dateien optional in eine Quarantäne.

== Description ==

Listet alle Medien ohne Zuordnung zu einem Beitrag und zeigt pro Datei, wo sie trotzdem noch verwendet wird (Inhalt, Meta, Optionen, Enfold u. a.). Der Scan ist rein lesend; Dateien werden nur auf ausdrücklichen Klick verändert.

* Quarantäne: Kandidaten in einen gesperrten Ordner verschieben, wiederherstellen oder endgültig löschen.
* Zugriffsdatum und optionales automatisches Aufräumen von Medien, die ungenutzt sind und seit X Monaten nicht abgerufen wurden (löscht nie automatisch).
* Access-Log-Auswertung im Browser: zeigt, ob Medien noch abgerufen werden (keine IP-Adressen oder User-Agents werden gespeichert).
* Duplikate und Einträge ohne Datei werden erkannt und geschützt.

„Keine Fundstelle“ ist ein Hinweis, kein Beweis. Vor dem Löschen immer ein Backup anlegen.

== Installation ==

1. ZIP unter Plugins → Installieren → Plugin hochladen hochladen und aktivieren.
2. Medien → Verwendungsprüfer öffnen und den Scan starten.
3. Beim Wechsel vom alten Ordner medien-verwendungspruefer die alte Version vorher deaktivieren und löschen; Einstellungen und Quarantäne bleiben erhalten.

== Changelog ==

= 1.11.0 =
* Neuer Button „Herunterladen, dann endgültig löschen“ in der Quarantäne-Ansicht: packt die markierten Medien (Originale, Größen und Backups) in eine ZIP-Datei, startet den Download und fragt vor dem Löschen noch einmal nach.

= 1.10.1 =
* Vor dem endgültigen Löschen von Medien erinnert ein Hinweis an ein Uploads-Backup, wenn UpdraftPlus installiert ist.

= 1.10.0 =
* Ist UpdraftPlus aktiv, startet ein neuer Button ein Backup nur des Uploads-Ordners (empfohlen vor dem endgültigen Löschen von Medien). Es läuft im Hintergrund über WP-Cron mit deinen UpdraftPlus-Speichereinstellungen; ein Link öffnet die UpdraftPlus-Seite.

= 1.9.0 =
* Optionaler Frontend-Scan: ruft alle öffentlichen Beitragstypen, Kategorie-/Autoren-/Datumsarchive und die dort gefundenen Stylesheets (inkl. @import) ab und durchsucht die gerenderte Ausgabe nach Medien. Findet Medien, die nur über Theme- oder Plugin-Ausgabe eingebunden sind. Die automatische Bereinigung wiederholt den Frontend-Scan, wenn der letzte manuelle Scan ihn genutzt hat.

= 1.8.2 =
* Übersetzungen ergänzt: Spanisch, Portugiesisch (Brasilien), Niederländisch, Polnisch, Japanisch und Chinesisch (vereinfacht).

= 1.8.1 =
* Link „Einstellungen“ in der Pluginliste, der die Plugin-Seite öffnet.

= 1.8.0 =
* Automatische Updates über GitHub-Releases (Plugin Update Checker 6.x) mit lokalisiertem „Details ansehen“-Popup; Englisch ist jetzt die Quellsprache (Deutsch, Dänisch, Italienisch und Französisch als Übersetzungen); Anzeigename „Media Usage Checker“ (auf Deutsch „Medien-Verwendungsprüfer“); Slug, Ordner und Textdomain in wp-media-usage-checker umbenannt.

= 1.7.0 =
* Nicht verschiebbare Kandidaten (Duplikate genutzter Einträge, fehlende Dateien) werden erkannt und gekennzeichnet; neue Aktionen zum Löschen nur des Eintrags; der automatische Lauf überspringt sie.

= 1.6.1 =
* Die Kacheln der Zusammenfassung stehen auf breiten Bildschirmen in einer Zeile.

= 1.6.0 =
* Die Kachel „Kandidaten“ zählt live nur ungenutzte Medien außerhalb der Quarantäne; neue Kachel „Größe der Quarantäne“.

= 1.5.0 =
* Zusammenführung mit „Medien-Aufräumer“: Zugriffsdatum, Spalte und Filter „Letzter Zugriff“, Einstellungsbox und optionaler automatischer Lauf per WP-Cron (verschiebt nur in die Quarantäne, löscht nie).

= 1.4.0 =
* Option, den Quarantäne-Ordner von UpdraftPlus-Backups auszuschließen.

= 1.3.2 =
* Fix: Bei großen Auswahlen mit Duplikaten wird „Kein Kandidat“ nicht mehr für bereits über ihre Duplikat-Gruppe verschobene Medien gemeldet.

= 1.3.1 =
* Fix: „Alle auswählen“ markiert alle Treffer des aktuellen Filters; Sammelaktionen laufen in Paketen zu 25.

= 1.3.0 =
* Access-Log-Auswertung (im Browser), Spalte und Filter „Abrufe“, zusätzliche Warnung vor der Quarantäne, CSV-Spalten.

= 1.2.2 =
* Fix: Duplikate werden beim Verschieben als Gruppe behandelt; eine von einem anderen Eintrag genutzte Datei wird nicht mehr verschoben.

= 1.2.1 =
* Fix: klarere Meldung mit erwartetem Pfad; fehlende Dateien werden als „Datei fehlt“ markiert.

= 1.2.0 =
* Sortierbare Tabellenköpfe (serverseitig über alle Treffer), per Tastatur bedienbar.

= 1.1.0 =
* Quarantäne mit Wiederherstellen und endgültigem Löschen, Filter „In Quarantäne“, Sammelaktionen, Sicherheitsprüfungen.

= 1.0.0 =
* Erste Version: Scan, Filter, Suche, Paginierung, CSV-Export, rein lesend.

