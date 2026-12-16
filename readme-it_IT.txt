=== Media Usage Checker ===
Contributors: michelechesi
Tags: media, media inutilizzati, pulizia, libreria multimediale, quarantena
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Elenca i media non allegati, mostra dove vengono ancora usati e sposta facoltativamente i file inutilizzati in quarantena.

== Description ==

Elenca tutti i media non allegati a un articolo e mostra dove ogni file viene ancora usato (contenuto, meta, opzioni, Enfold e altro). La scansione è di sola lettura; i file vengono modificati solo con un clic esplicito.

* Quarantena: sposta i candidati in una cartella protetta, ripristinali o eliminali definitivamente.
* Data di accesso e pulizia automatica facoltativa dei media inutilizzati e non richiesti da X mesi (non elimina mai automaticamente).
* Analisi del log degli accessi nel browser: mostra se i media vengono ancora richiesti (non vengono salvati indirizzi IP né user agent).
* Duplicati e voci senza file vengono riconosciuti e protetti.

«Nessun riferimento trovato» è un indizio, non una prova. Fai sempre un backup prima di eliminare.

== Installation ==

1. Carica lo ZIP da Plugin → Aggiungi nuovo → Carica plugin e attivalo.
2. Apri Media → Controllo utilizzo media e avvia la scansione.
3. Se passi dalla vecchia cartella medien-verwendungspruefer, disattiva ed elimina prima quella versione; impostazioni e quarantena vengono mantenute.

== Changelog ==

= 1.11.0 =
* Nuovo pulsante “Scarica, poi elimina definitivamente” nella vista quarantena: comprime i media selezionati (originali, dimensioni e backup) in un file ZIP, avvia il download e chiede conferma ancora una volta prima di eliminare.

= 1.10.1 =
* Prima dell’eliminazione definitiva dei media, un avviso ricorda di creare un backup di uploads se UpdraftPlus è installato.

= 1.10.0 =
* Se UpdraftPlus è attivo, un nuovo pulsante avvia il backup della sola cartella uploads (consigliato prima di eliminare definitivamente i media). Viene eseguito in background tramite WP-Cron con le impostazioni di archiviazione di UpdraftPlus; un link apre la pagina di UpdraftPlus.

= 1.9.0 =
* Scansione frontend opzionale: recupera tutti i tipi di contenuto pubblici, gli archivi di termini/autori/date e i fogli di stile trovati (incl. @import) e cerca i media nell’output renderizzato. Trova i media usati solo dall’output di tema o plugin. La pulizia automatica ripete la scansione frontend se l’ultima scansione manuale l’ha usata.

= 1.8.2 =
* Aggiunte traduzioni: spagnolo, portoghese (Brasile), olandese, polacco, giapponese e cinese (semplificato).

= 1.8.1 =
* Aggiunto il link «Impostazioni» nell'elenco dei plugin, che apre la pagina del plugin.

= 1.8.0 =
* Aggiornamenti automatici tramite release GitHub (Plugin Update Checker 6.x) con popup «Visualizza dettagli» localizzato; l'inglese è ora la lingua di origine (tedesco, danese, italiano e francese come traduzioni); nome visualizzato «Media Usage Checker»; slug, cartella e text domain rinominati in wp-media-usage-checker.

= 1.7.0 =
* I candidati non spostabili (duplicati di voci usate, file mancanti) vengono riconosciuti e contrassegnati; nuove azioni per eliminare solo la voce; l'esecuzione automatica li salta.

= 1.6.1 =
* I riquadri del riepilogo sono su una sola riga negli schermi larghi.

= 1.6.0 =
* Il riquadro «Candidati» conta in tempo reale solo i media inutilizzati non in quarantena; nuovo riquadro «Dimensione della quarantena».

= 1.5.0 =
* Unito a «Medien-Aufräumer»: data di accesso, colonna e filtro «Ultimo accesso», riquadro impostazioni ed esecuzione automatica facoltativa tramite WP-Cron (sposta solo in quarantena, non elimina mai).

= 1.4.0 =
* Opzione per escludere la cartella di quarantena dai backup di UpdraftPlus.

= 1.3.2 =
* Correzione: con selezioni ampie e duplicati non viene più segnalato «Non è un candidato» per i media già spostati tramite il loro gruppo di duplicati.

= 1.3.1 =
* Correzione: «Seleziona tutto» seleziona tutti i risultati del filtro attuale; le azioni di massa procedono a lotti di 25.

= 1.3.0 =
* Analisi del log degli accessi (nel browser), colonna e filtro «Richieste», avviso aggiuntivo prima della quarantena, colonne CSV.

= 1.2.2 =
* Correzione: i duplicati vengono trattati come gruppo durante lo spostamento; un file ancora usato da un'altra voce non viene più spostato.

= 1.2.1 =
* Correzione: messaggio più chiaro con il percorso previsto; i file mancanti sono contrassegnati come «File mancante».

= 1.2.0 =
* Intestazioni di tabella ordinabili (lato server su tutti i risultati), utilizzabili da tastiera.

= 1.1.0 =
* Quarantena con ripristino ed eliminazione definitiva, filtro «In quarantena», azioni di massa, controlli di sicurezza.

= 1.0.0 =
* Prima versione: scansione, filtri, ricerca, paginazione, esportazione CSV, sola lettura.

