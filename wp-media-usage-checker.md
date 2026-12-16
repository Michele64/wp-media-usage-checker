# Medien-Verwendungsprüfer (wp-media-usage-checker)

**Version:** 1.11.0

WordPress-Plugin (PHP ≥ 7.4, WordPress ≥ 5.8). Anzeigename englisch „Media Usage Checker“, auf Deutsch „Medien-Verwendungsprüfer“.

Listet alle Medien ohne Zuordnung zu einem Beitrag („nicht angehängt“) und zeigt pro Datei, **wo sie trotzdem noch verwendet wird**. Der **Scan ist rein lesend**. Dateien werden nur auf ausdrücklichen Klick verändert: erst in eine **Quarantäne** (wiederherstellbar), danach optional endgültig löschen. Optional läuft das Verschieben alter, ungenutzter Medien automatisch (siehe „Zugriffsdatum“); endgültig gelöscht wird nie automatisch.

## Installation

1. ZIP unter *Plugins → Installieren → Plugin hochladen* hochladen (oder den Ordner `wp-media-usage-checker` per FTP nach `wp-content/plugins/` kopieren).
2. Aktivieren.
3. *Medien → Verwendungsprüfer* öffnen und **Scan starten**.

## Was wird durchsucht?

| Quelle | Beispiele |
| --- | --- |
| Beiträge, Seiten, eigene Beitragstypen | Inhalt, Auszug, Enfold-Layout-Builder-Shortcodes, Gutenberg-Blöcke, Custom CSS |
| Beitrags-Metadaten | Beitragsbild, Enfold-Layout-Builder-Daten, ACF-/Plugin-Felder |
| Optionen | Enfold-Theme-Optionen, `theme_mods_*`, Widgets, Site-Icon, SEO-Plugins |
| Term-Metadaten | Kategorie-/Produktkategorie-Bilder |
| Benutzer-Metadaten | Avatare |

Erkannt werden Verweise per **Dateiname/URL** (inkl. Größenvarianten wie `-300x200`, `-scaled`, `@2x`, `bild.jpg.webp`) und per **Attachment-ID** (`wp-image-123`, `"id":123`, `attachment='123'`, `ids="1,2,3"`, Beitragsbild u. a.).

## Grenzen

„Keine Fundstelle“ ist ein **Hinweis, kein Beweis**. Nicht erkannt werden Verweise aus Theme-/Plugin-Dateien, von externen Seiten, aus Newslettern oder Dateien, die nur auf dem Server liegen. Vor dem Löschen immer ein Backup anlegen und Kandidaten zunächst im Frontend gegenprüfen.

Der Abgleich per Dateiname erfolgt ohne Verzeichnis. Gleichnamige Dateien aus verschiedenen Monatsordnern gelten daher beide als „verwendet“ (Fehlalarm in sicherer Richtung).

## Quarantäne (ab 1.1.0)

Empfohlener Ablauf: **Backup → Scan → Kandidaten in Quarantäne → Seite einige Tage testen → endgültig löschen**.

- Im Filter „Keine Fundstelle (Kandidaten)“ Einträge anhaken und *Auswahl in Quarantäne verschieben* klicken. Verschoben werden Original, alle Größen, `original_image`, Backup-Größen und vorhandene WebP-/AVIF-Begleitdateien nach `wp-content/uploads/mvp-quarantine/<ID>/…` (per `.htaccess` gesperrt). Der Mediathek-Eintrag bleibt in der Datenbank, das Medium ist aber nicht mehr abrufbar, so fällt ein Fehlen im Frontend auf.
- Im Filter „In Quarantäne“ lässt sich alles mit *Auswahl wiederherstellen* an den Originalort zurückholen. Ist der Zielpfad inzwischen belegt, wird nichts überschrieben und die Quarantäne bleibt bestehen.
- *Auswahl endgültig löschen* entfernt Mediathek-Eintrag und Quarantäne-Dateien und ist **nicht rückgängig zu machen**. Das geht nur für Medien in Quarantäne.
- **Duplikate:** Zeigen mehrere Mediathek-IDs auf dieselbe Datei, werden sie als Gruppe behandelt. Die Datei wird einmal verschoben, alle IDs der Gruppe gelten als „in Quarantäne“ und werden gemeinsam wiederhergestellt oder gelöscht. Wird eine der IDs noch genutzt oder ist angehängt, wird die Datei **nicht** verschoben (Meldung: „Dieselbe Datei wird auch von Medium #… genutzt“).
- Meldet das Verschieben „Keine Dateien auf dem Server gefunden (erwartet: …)“, existiert der Mediathek-Eintrag, aber die Datei liegt nicht mehr unter dem hinterlegten Pfad (in der Tabelle als rotes „Datei fehlt“ markiert). Solche Einträge werden bewusst nicht angefasst: Auch bei Offload-Plugins (S3/CDN) oder verschobenen Upload-Ordnern fehlt die Datei lokal, obwohl sie noch existiert.
- Verschoben werden nur Medien, die im letzten Scan als „nicht angehängt“ und ohne Fundstelle galten. Nach größeren Änderungen an der Seite vorher neu scannen.
- Der Quarantäne-Ordner wird beim Deinstallieren **nicht** automatisch entfernt: vorher wiederherstellen oder endgültig löschen.

## Access-Log-Auswertung (ab 1.3.0)

Ergänzt die Suche im Inhalt um Belege aus der Praxis: Werden Dateien noch abgerufen – etwa von Podcast-Apps, Newslettern oder fremden Seiten, die das Plugin nicht sehen kann?

1. Beim Hoster die Access-Logs herunterladen (Apache/nginx, Combined Log Format; `.log`, `.txt` oder `.gz`), möglichst mehrere Monate.
2. Im Ergebnisbereich unter „Access-Log (optional)“ die Dateien wählen und „Log auswerten“ klicken.
3. Die Tabelle bekommt die sortier- und filterbare Spalte „Abrufe“ (Anzahl ohne Bots, letzter Abruf, häufigste Referrer, Bot-Abrufe). Abrufe von der eigenen Domain werden rot markiert (Verwendung evtl. nicht erkannt).
4. Vor dem Verschieben in die Quarantäne erscheint eine zusätzliche Warnung, wenn ausgewählte Medien Abrufe haben. Der CSV-Export enthält die Log-Spalten.

Datenschutz: Die Logs werden im Browser gelesen. Zum Server gehen nur aggregierte Zeilen (Pfad, Referrer-Host, Bot ja/nein, Anzahl, Zeitraum); gespeichert werden Zähler je Medium. Keine IP-Adressen, User-Agents oder vollständigen Referrer-URLs.

Hinweise: Gezählt werden GET/HEAD mit Status 200/206/304 auf `uploads/`. Bereits importierte Dateien (Name, Größe, Änderungsdatum) werden übersprungen. Bricht ein Import ab, sollte „Log-Daten verwerfen“ und neu importieren gewählt werden, sonst können einzelne Abrufe doppelt zählen. Keine Abrufe im Logzeitraum sind ein Hinweis, kein Beweis.

## Nicht verschiebbare Medien (ab 1.7.0)

In der Liste „Keine Fundstelle“ erscheinen zwei Arten von Medien mit eigenem Hinweis. Sie lassen sich nicht auswählen und werden weder von „Alle auswählen“ noch vom automatischen Lauf angefasst:

- **Duplikat von #X:** Mehrere Mediathek-Einträge zeigen auf dieselbe Datei, und #X ist angehängt oder verwendet. Die Datei muss an ihrem Platz bleiben.
- **Datei fehlt:** Der Eintrag existiert, die Datei nicht mehr.

Mit **„Nur Eintrag löschen“** (je Zeile) oder **„Nicht verschiebbare Einträge löschen (N)“** entfernst du diese Einträge aus der Mediathek. Bei Duplikaten bleibt die gemeinsame Datei erhalten. Das Löschen ist endgültig (kein Quarantäne-Schritt), weil es nichts zu verschieben gibt.

## Zugriffsdatum und automatisches Aufräumen (ab 1.5.0)

Ergänzt die Verwendungsprüfung um die Frage „Wann wurde zuletzt auf die Datei zugegriffen?“. So lassen sich ungenutzte **und** lange nicht abgerufene Medien gezielt aufräumen.

- **Einstellungen** (Box „Zugriffsdatum und automatisches Aufräumen“): Grenzwert in Monaten (Standard 12) und Datumsbasis. Es zählt der neueste Zeitstempel über das Original und alle Bildgrößen. Basis wählbar: neuester Wert aus Zugriffs- und Änderungsdatum (Standard), nur Zugriffsdatum (atime), nur Änderungsdatum (mtime) oder Upload-Datum.
- **Ergebnisliste:** Spalte „Letzter Zugriff“ (sortierbar; älter als der Grenzwert wird rot dargestellt) und Filter „Zugriff“. Für „alles, was nicht genutzt wird und älter als X Monate ist“: Anzeigen *Keine Fundstelle*, Zugriff *älter als der Grenzwert*, *Alle auswählen*, *Auswahl in Quarantäne verschieben*.
- **Automatischer Lauf** (optional, aus bis auf Widerruf): WP-Cron täglich oder wöchentlich. Der Lauf scannt die Mediathek serverseitig in fortsetzbaren Schritten (strenger Modus, ohne Revisionen) und verschiebt dann höchstens „Max. Dateien pro Lauf“ Medien in die Quarantäne, die keine Fundstelle haben und deren letzter Zugriff vor dem Grenzwert liegt. Medien mit unbekanntem Zugriff (Datei fehlt) werden nicht angefasst. Ein manueller Scan wird dabei überschrieben. Bei seltenem Seitenaufruf läuft WP-Cron verspätet; ein System-Cron auf `wp-cron.php` ist zuverlässiger.

**Wichtig – Zugriffszeiten sind nicht überall verlässlich:**

- Bei Servern mit `noatime` (oder `relatime` mit seltener Aktualisierung) bleibt das Zugriffsdatum alt. Die Box erkennt das per Stichprobe und warnt. Dann besser „Änderungsdatum“ oder „Upload-Datum“ wählen.
- Backups, Virenscanner und Synchronisierung lesen Dateien und frischen das Datum auf (Medien wirken neuer, als sie sind).
- Hinter einem CDN oder Cache liest der Ursprungsserver die Dateien nicht (Medien wirken älter, als sie sind). Hier hilft die Access-Log-Auswertung.

## Optionen

- **Revisionen einbeziehen:** durchsucht zusätzlich Revisionen (gründlicher, langsamer).
- **Strikter Modus:** wertet jede Zahl in Metadaten/Optionen als mögliche Medien-ID (mehr Treffer, mehr Fehlalarme). Standardmäßig werden Zahlen nur bei passenden Feldnamen (z. B. `image`, `logo`, `thumbnail`, `gallery`) gewertet.

## Sprachen

Quellsprache der Texte ist Englisch. Übersetzungen: Deutsch, Dänisch, Italienisch, Französisch, Spanisch, Portugiesisch (Brasilien), Niederländisch, Polnisch, Japanisch, Chinesisch (`languages/`, `de_DE`, `da_DK`, `it_IT`, `fr_FR`, `es_ES`, `pt_BR`, `nl_NL`, `pl_PL`, `ja`, `zh_CN`).

## Versionierung

SemVer `MAJOR.MINOR.PATCH` – siehe Abschnitt „Versionsverlauf“ unten. Die Version steht im Plugin-Header, in der Konstante `MVP_VERSION`, als Zeile `**Version:**` in `README.md` und in dieser Datei sowie als `Stable tag` in allen readmes.

## Deinstallation

Beim Löschen des Plugins werden die gespeicherten Scan-Daten (`mvp_index`, `mvp_refs`, `mvp_state`, `mvp_version`, `mvp_logstats`, `mvp_settings`, `mvp_auto_progress`, `mvp_auto_last`) sowie die Cron-Termine aus der Datenbank entfernt. Zwischendurch geht das mit *Ergebnisse verwerfen*. Dateien in der Quarantäne bleiben davon unberührt.

## Entwicklung, Updates und Release

- Textdomain und Slug: `wp-media-usage-checker` (früher `medien-verwendungspruefer`). Interne Bezeichner (`MVP_*`, `mvp_*`, Optionen, Quarantäne-Ordner `mvp-quarantine`, Post-Meta `_mvp_quarantine`) bleiben unverändert, damit vorhandene Daten weiter funktionieren. Beim Wechsel vom alten Ordner die alte Version vorher deaktivieren und löschen.
- Plugin Update Checker 6.x in `lib/plugin-update-checker/`, Start bei `init` (Priorität 20) nur im Backend, bei Cron und in WP-CLI (`mvp_init_updater()`); optionale Konstante `MVP_GITHUB_TOKEN`.
- Das Popup „Details ansehen“ zeigt die lokalisierte `readme-{locale}.txt` (Filter `mvp_localize_plugin_info`, Sprach-Fallback z. B. `de_AT` → `de_DE`).
- `release.sh` liest die Version (ändert keine Dateien), prüft sie in Header, `MVP_VERSION`, `README.md`, dieser Datei und allen readmes, committet, taggt, pusht und erstellt das GitHub-Release mit ZIP-Asset (`git archive`, Ordner im ZIP ohne Version; `export-ignore` in `.gitattributes`).
- Neue Texte: Quelltexte Englisch, in `.pot`/`.po` ergänzen und zu `.mo` kompilieren (alle elf Sprachen).

## Versionsverlauf

### 1.11.0 – 2026-12-16

- Neu: Button „Herunterladen, dann endgültig löschen“ (nur im Filter „Quarantäne“). Ablauf: Bestätigung → POST an `admin-post.php?action=mvp_download` (Nonce `mvp_download`, nur `manage_options`, max. 500 IDs) → der Server packt die Quarantäne-Dateien der markierten Medien (Originale, Größen, Backups, WebP/AVIF; Pfade wie im Uploads-Ordner) per `ZipArchive` in eine ZIP-Datei und sendet sie als Download → sobald der Browser den Download beginnt (Cookie `mvp_dl_<token>`), folgt eine zweite Bestätigung → erst dann `purge`. Schlägt der Download fehl (Fehlerseite im versteckten iframe, kein Cookie nach 10 Minuten), wird nichts gelöscht.
- Hinweis: Das Plugin kann nicht prüfen, ob der Browser die Datei vollständig gespeichert hat – daher die zweite Bestätigung. Voraussetzung: PHP-Erweiterung `zip`.

### 1.10.1 – 2026-12-16

- Neu: Ist UpdraftPlus aktiv, ergänzt die Bestätigung vor dem endgültigen Löschen einen Hinweis, vorher ein Uploads-Backup zu erstellen (i18n-Schlüssel `purgeHint`).

### 1.10.0 – 2026-12-16

- Neu: Ist UpdraftPlus aktiv, gibt es im Bereich „Backups (UpdraftPlus)“ den Button „Uploads-Ordner jetzt sichern“. Er plant per `wp_schedule_single_event` (Hook `mvp_updraft_backup_run`) einen WP-Cron-Lauf, der `$updraftplus->boot_backup( true, false, array( 'uploads' ) )` aufruft – nur Dateien, nur die Entität „uploads“, mit den UpdraftPlus-Speichereinstellungen. Sperre 10 Minuten (Transient `mvp_backup_lock`) gegen Doppelstarts; Link „UpdraftPlus öffnen“ (`options-general.php?page=updraftplus`).
- Hinweis: Das Backup läuft ohne Rückmeldung an das Plugin; Fortschritt und Ergebnis zeigt UpdraftPlus selbst. Ist die Quarantäne vom Backup ausgeschlossen, fehlt sie auch darin.

### 1.9.0 – 2026-12-16

- Neu: optionaler **Frontend-Scan** (Checkbox „Auch das Frontend durchsuchen“). Neue Phase `frontend` im Scanner: ruft alle öffentlichen Beitragstypen (veröffentlicht, ohne Passwort), Term-, Autoren-, Monats- und Post-Type-Archive sowie die Startseite per `wp_remote_get` ab, liest die verlinkten Stylesheets (nur eigener Host, inkl. `@import`) und durchsucht die gerenderte Ausgabe nur nach Dateinamen und `wp-image-<ID>` (keine generische ID-Erkennung, um Fehltreffer durch Nutzer-/Term-IDs zu vermeiden). Treffer erscheinen als „Frontend: /pfad/“.
- Die URL-Warteschlange liegt in der Option `mvp_queue` (wird nach dem Scan gelöscht); Permalinks werden erst beim Abruf aufgelöst. Filter: `mvp_frontend_request_args`, `mvp_frontend_is_local_url`.
- Die automatische Bereinigung wiederholt den Frontend-Scan, wenn der letzte manuelle Scan ihn genutzt hat.
- Grenzen: nur öffentlich sichtbare Inhalte, kein JavaScript-Rendering, Seiten hinter Login/Basic-Auth werden nicht erfasst (Fehlerzähler in der Zusammenfassung).

### 1.8.2 – 2026-12-14

- Neu: Übersetzungen für Spanisch (`es_ES`), Portugiesisch (`pt_BR`), Niederländisch (`nl_NL`), Polnisch (`pl_PL`), Japanisch (`ja`) und Chinesisch (`zh_CN`) samt lokalisierten `readme-<locale>.txt`.

### 1.8.1 – 2026-12-14

- Neu: Link „Einstellungen“ in der Pluginliste, der direkt zur Seite *Medien → Usage Checker* führt.

### 1.8.0 – 2026-12-14

- Neu: **Automatische Updates über GitHub-Releases** (Plugin Update Checker 6.x) mit lokalisiertem „Details ansehen“-Popup.
- Geändert: Quellsprache der Texte ist jetzt **Englisch** (Deutsch, Dänisch, Italienisch und Französisch als Übersetzungen); Anzeigename „Media Usage Checker“ (auf Deutsch weiterhin „Medien-Verwendungsprüfer“); Code-Kommentare englisch.
- Geändert: Slug, Ordner, Hauptdatei und Textdomain heißen jetzt `wp-media-usage-checker` (vorher `medien-verwendungspruefer`). Alte Version vorher deaktivieren und löschen; Einstellungen und Quarantäne bleiben erhalten.
- Neu: Plugin URI auf GitHub, `readme.txt` und `readme-{locale}.txt`, englische `README.md`, `release.sh`. Der frühere `CHANGELOG.md` ist in diese Datei (Versionsverlauf) und in die readmes übergegangen.

### 1.7.0 – 2026-11-10

- Neu: **Nicht verschiebbare Kandidaten werden erkannt und gekennzeichnet.** Zwei Fälle: (1) *Duplikat von #X* – derselbe Dateipfad gehört auch zu einem Eintrag, der angehängt oder verwendet ist; ein Verschieben würde dort ein Bild zerstören. (2) *Datei fehlt* – auf dem Server liegt nichts mehr (Datenbank-Leiche). Beide zeigen in der Liste ein eigenes Badge samt Hinweis, ihre Checkbox ist deaktiviert und „Alle auswählen“ überspringt sie. Dadurch entfallen die bisherigen Fehlschläge bei „Auswahl in Quarantäne verschieben“.
- Geändert: Die Kachel **„Kandidaten“** zählt diese Medien nicht mehr mit; darunter steht eine Zeile mit der Anzahl der Duplikate und der Einträge ohne Datei.
- Neu: Aktion **„Nur Eintrag löschen“** (je Zeile) und **„Nicht verschiebbare Einträge löschen (N)“** (alle auf einmal), jeweils mit Rückfrage. Es wird nur der Eintrag in der Mediathek entfernt. Bei Duplikaten bleibt die gemeinsame Datei samt Bildgrößen erhalten (der Filter `wp_delete_file` wird währenddessen gesperrt). Der Server prüft vor jedem Löschen erneut, dass der Eintrag wirklich nicht verschiebbar ist; alles andere wird abgelehnt.
- Geändert: Der automatische Lauf überspringt nicht verschiebbare Medien, statt sie bei jedem Durchgang als „fehlgeschlagen“ zu zählen. Die Übersicht zeigt zusätzlich „übersprungen“.
- Intern: `MVP_Access::blocked_one()`, `blocked_all()` (Ergebnis 15 Minuten im Transient `mvp_blocked`, wird nach jeder Aktion verworfen und bei der Deinstallation entfernt), `drop_entry()`; `MVP_Quarantine::has_files()`.
- Übersetzungen (EN, DA, IT, FR) ergänzt (10 neue Texte).

### 1.6.1 – 2026-11-09

- Geändert: Die Kacheln der Ergebnis-Zusammenfassung stehen auf breiten Bildschirmen in **einer Zeile** (gleich breit). Unter 960 px Breite brechen sie weiterhin um.

### 1.6.0 – 2026-11-09

- Geändert: Die Kachel „Keine Fundstelle“ heißt jetzt **„Kandidaten“** und zählt live nur Medien ohne Fundstelle, die nicht in der Quarantäne liegen. Sie stimmt damit mit der Liste (Filter „Keine Fundstelle (Kandidaten)“) überein. Vorher enthielt die Scan-Zahl auch Medien, die danach in die Quarantäne verschoben wurden.
- Neu: Kachel **„Größe der Quarantäne“** (alle Dateien in `mvp-quarantine`, Original und Bildgrößen; zwischengespeichert, Transient `mvp_qsize`).
- Übersetzungen (EN, DA, IT, FR) ergänzt.

### 1.5.0 – 2026-11-09

Zusammenführung mit dem Plugin „Medien-Aufräumer“ (Aufräumen nach Zugriffsdatum). Die Verwendungsprüfung ersetzt dessen einfachere Schutzprüfung.

- Neu: **Zugriffsdatum**. Der letzte Zugriff wird als neuester Zeitstempel über Original und alle Bildgrößen ermittelt. Datumsbasis wählbar: neuester Wert aus Zugriffs- und Änderungsdatum, nur atime, nur mtime oder Upload-Datum.
- Neu: Spalte „Letzter Zugriff“ (sortierbar, alte Werte rot) und Filter „Zugriff“ (älter als / innerhalb des Grenzwerts) in der Ergebnisliste, außerdem eine Spalte im CSV-Export. Zusammen mit „Keine Fundstelle“ und „Alle auswählen“ lassen sich alle ungenutzten und alten Medien in einem Schritt in die Quarantäne verschieben.
- Neu: Box „Zugriffsdatum und automatisches Aufräumen“ mit Grenzwert in Monaten und Datumsbasis. Sie warnt, wenn der Server Zugriffszeiten offenbar nicht aktualisiert (noatime), und weist auf Backups, Virenscanner und CDN als Fehlerquellen hin.
- Neu: **Automatischer Lauf** per WP-Cron (täglich oder wöchentlich, Limit pro Lauf). Scannt serverseitig in fortsetzbaren Schritten (strenger Modus) und verschiebt nur Medien ohne Fundstelle mit letztem Zugriff vor dem Grenzwert in die Quarantäne. Es wird nie endgültig gelöscht; Medien mit unbekanntem Zugriff (Datei fehlt) bleiben unberührt. Ein manueller Scan wird dabei überschrieben.
- Intern: Kandidaten- und Duplikat-Prüfung der Quarantäne liegt jetzt in `MVP_Access`, sodass manuelle Sammelaktion und automatischer Lauf dieselbe Logik nutzen.
- Neue Optionen `mvp_settings`, `mvp_auto_progress`, `mvp_auto_last` (werden bei der Deinstallation entfernt). Bestehende Daten und Quarantäne bleiben unverändert kompatibel.
- Übersetzungen (EN, DA, IT, FR) ergänzt.

### 1.4.0 – 2026-11-08

- Neu: Option „Quarantäne-Ordner von UpdraftPlus-Backups ausschließen“ (nur sichtbar, wenn UpdraftPlus aktiv ist). Trägt `mvp-quarantine` in die Upload-Ausschlussliste von UpdraftPlus ein und entfernt den Eintrag beim Abwählen wieder; andere Einträge bleiben unberührt.
- Übersetzungen (EN, DA, IT, FR) ergänzt.

### 1.3.2 – 2026-11-08

- Fix: Bei großen Auswahlen mit Duplikaten meldete ein späteres Paket „Kein Kandidat“ für Medien, die ein früheres Paket schon über ihre Duplikat-Gruppe in die Quarantäne verschoben hatte. Solche Einträge zählen jetzt als erledigt.

### 1.3.1 – 2026-11-08

- Fix: Die Kopf-Checkbox „Alle auswählen“ markiert jetzt alle Treffer des aktuellen Filters, nicht nur die angezeigte Seite. Die Auswahl bleibt beim Blättern und Sortieren erhalten; „X von Y ausgewählt“ wird angezeigt.
- Sammelaktionen werden automatisch in Paketen zu 25 Einträgen abgearbeitet. Die Log-Warnung berücksichtigt alle ausgewählten Medien.
- Übersetzungen (EN, DA, IT, FR) ergänzt.

### 1.3.0 – 2026-11-08

- Neu: **Access-Log-Auswertung**. Logdateien (auch `.gz`, mehrere gleichzeitig) werden im Browser gelesen und zeigen je Medium, ob es noch abgerufen wird – inkl. letztem Abruf, häufigsten Referrern, Bot-Abrufen und Abrufen von der eigenen Seite.
- Neu: Spalte „Abrufe“ (sortierbar), Filter „Abrufe: Alle / Mit / Ohne“, Log-Zeitraum in der Zusammenfassung, zusätzliche Spalten im CSV-Export.
- Neu: Zusatzwarnung vor der Quarantäne, wenn ausgewählte Medien laut Log noch abgerufen wurden.
- Datenschutz: Es werden nur Zähler je Medium gespeichert (keine IPs, User-Agents oder vollständigen Referrer). Deinstallation entfernt `mvp_logstats`.
- Übersetzungen (EN, DA, IT, FR) ergänzt.

### 1.2.2 – 2026-11-08

- Fix: Mehrere Mediathek-IDs mit derselben Datei (Duplikate) führten beim Verschieben in die Quarantäne zu „Keine Dateien auf dem Server gefunden“, weil die erste ID die Datei bereits verschoben hatte. Duplikate werden jetzt als Gruppe behandelt (einmal verschieben, gemeinsam wiederherstellen/löschen).
- Fix: Wird dieselbe Datei noch von einem genutzten oder angehängten Eintrag verwendet, wird sie nicht mehr verschoben.
- Duplikate, die in 1.1.0–1.2.1 bereits verschoben wurden, lassen sich erneut auswählen und treten der bestehenden Quarantäne bei (Altdaten bleiben lesbar).
- Übersetzungen (EN, DA, IT, FR) ergänzt.

### 1.2.1 – 2026-11-08

- Fix: Die Meldung „Keine Dateien auf dem Server gefunden“ nennt jetzt den erwarteten Dateipfad.
- Fix: Medien, deren Datei auf dem Server fehlt, werden in der Spalte „Größe“ rot als „Datei fehlt“ markiert (auch beim Sortieren nach Größe sichtbar).
- Übersetzungen (EN, DA, IT, FR) ergänzt.

### 1.2.0 – 2026-11-08

- Neu: Ergebnistabelle ist **im Tabellenkopf sortierbar** (Datei/Titel, Typ, Größe, Datum, Status/Fundstellen). Klick wechselt zwischen auf- und absteigend, der Pfeil zeigt die aktive Spalte. Standard: Datum absteigend.
- Sortiert wird serverseitig über alle Treffer, nicht nur über die aktuelle Seite. Der CSV-Export übernimmt die gewählte Sortierung.
- Bedienbar per Tastatur (Schaltflächen im Kopf, `aria-sort`).

### 1.1.0 – 2026-11-08

- Neu: **Quarantäne**. Ausgewählte Kandidaten (ohne Fundstelle) lassen sich per Klick in den gesperrten Ordner `uploads/mvp-quarantine/` verschieben (Original, alle Größen, `original_image`, Backup-Größen, WebP/AVIF-Begleitdateien). Der Mediathek-Eintrag bleibt bestehen.
- Neu: Wiederherstellen aus der Quarantäne und endgültiges Löschen (nur für Medien in Quarantäne).
- Neu: Filter „In Quarantäne“, Checkboxen, Sammelaktionen, Kennzahl „In Quarantäne“.
- Sicherheit: Verschieben nur für Medien, die im letzten Scan als „nicht angehängt“ und ohne Fundstelle galten; Pfadprüfung gegen Path-Traversal; Quarantäne-Ordner mit `.htaccess` und `index.php` geschützt.
- Der Scan bleibt rein lesend. Dateien werden nur auf ausdrücklichen Klick (mit Bestätigung) verändert.
- Übersetzungen (EN, DA, IT, FR) für alle neuen Texte.

### 1.0.0 – 2026-11-08

- Erste Version.
- Admin-Seite unter *Medien → Verwendungsprüfer*.
- Scan in kleinen Schritten (Zeitbudget pro Request, shared-hosting-tauglich).
- Durchsucht Beiträge/Seiten/Layouts, Beitrags-Metadaten, Optionen (inkl. Enfold-Theme-Optionen), Term- und Benutzer-Metadaten.
- Erkennt Verweise per URL/Dateiname (auch Größenvarianten, `-scaled`, `@2x`, WebP-Doppelendungen) und per Attachment-ID (Gutenberg, `wp-image-ID`, Shortcode-Attribute wie `attachment='123'`, `ids="1,2,3"`).
- Filter (Kandidaten / verwendet / alle), Typfilter, Suche, Paginierung, CSV-Export.
- Rein lesend, löscht keine Dateien.
- Übersetzungen: Englisch (US/GB), Dänisch, Italienisch, Französisch.
