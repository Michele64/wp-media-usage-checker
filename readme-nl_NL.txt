=== Media Usage Checker ===
Contributors: michelechesi
Tags: media, ongebruikte media, opschonen, mediabibliotheek, quarantaine
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Toont niet-gekoppelde media, laat zien waar ze nog worden gebruikt en verplaatst ongebruikte bestanden optioneel naar een quarantaine.

== Description ==

Toont alle media die niet aan een bericht zijn gekoppeld en laat per bestand zien waar het toch nog wordt gebruikt (inhoud, meta, opties, Enfold e.a.). De scan is alleen-lezen; bestanden worden alleen na een expliciete klik gewijzigd.

* Quarantaine: kandidaten naar een afgeschermde map verplaatsen, herstellen of definitief verwijderen.
* Toegangsdatum en optionele automatische opschoning van ongebruikte media die al X maanden niet zijn opgevraagd (verwijdert nooit automatisch).
* Analyse van het toegangslog in de browser: toont of media nog worden opgevraagd (er worden geen IP-adressen of user agents opgeslagen).
* Duplicaten en items zonder bestand worden herkend en beschermd.

“Geen treffer gevonden” is een aanwijzing, geen bewijs. Maak altijd een back-up voordat je iets verwijdert.

== Installation ==

1. Upload de ZIP via Plugins → Nieuwe plugin → Plugin uploaden en activeer hem.
2. Open Media → Usage Checker en start de scan.
3. Bij de overstap van de oude map medien-verwendungspruefer eerst de oude versie deactiveren en verwijderen; instellingen en quarantaine blijven behouden.

== Changelog ==

= 1.11.0 =
* Nieuwe knop “Downloaden, daarna definitief verwijderen” in de quarantaineweergave: verpakt de geselecteerde media (originelen, formaten en back-ups) in een ZIP-bestand, start de download en vraagt nog eens om bevestiging voordat er wordt verwijderd.

= 1.10.1 =
* Vóór het definitief verwijderen van media herinnert een melding aan een uploads-back-up als UpdraftPlus is geïnstalleerd.

= 1.10.0 =
* Als UpdraftPlus actief is, start een nieuwe knop een back-up van alleen de uploads-map (aanbevolen vóór het definitief verwijderen van media). Hij draait op de achtergrond via WP-Cron met je UpdraftPlus-opslaginstellingen; een link opent de UpdraftPlus-pagina.

= 1.9.0 =
* Optionele frontend-scan: haalt alle openbare berichttypen, term-/auteur-/datumarchieven en de daar gevonden stylesheets (incl. @import) op en doorzoekt de gerenderde uitvoer op media. Vindt media die alleen via thema- of plugin-uitvoer worden gebruikt. De automatische opschoning herhaalt de frontend-scan als de laatste handmatige scan die gebruikte.

= 1.8.2 =
* Vertalingen toegevoegd: Spaans, Portugees (Brazilië), Nederlands, Pools, Japans en Chinees (vereenvoudigd).

= 1.8.1 =
* Link “Instellingen” toegevoegd aan de pluginlijst die de pluginpagina opent.

= 1.8.0 =
* Automatische updates via GitHub-releases (Plugin Update Checker 6.x) met gelokaliseerde popup “Details bekijken”; Engels is nu de brontaal (Duits, Deens, Italiaans en Frans als vertalingen); weergavenaam “Media Usage Checker”; slug, map en tekstdomein hernoemd naar wp-media-usage-checker.

= 1.7.0 =
* Niet-verplaatsbare kandidaten (duplicaten van gebruikte items, ontbrekende bestanden) worden herkend en gemarkeerd; nieuwe acties om alleen het item te verwijderen; de automatische run slaat ze over.

= 1.6.1 =
* De tegels van het overzicht staan op brede schermen op één regel.

= 1.6.0 =
* De tegel “Kandidaten” telt live alleen ongebruikte media buiten de quarantaine; nieuwe tegel “Grootte quarantaine”.

= 1.5.0 =
* Samengevoegd met “Medien-Aufräumer”: toegangsdatum, kolom en filter “Laatste toegang”, instellingenvak en optionele automatische run via WP-Cron (verplaatst alleen naar quarantaine, verwijdert nooit).

= 1.4.0 =
* Optie om de quarantainemap uit te sluiten van UpdraftPlus-back-ups.

= 1.3.2 =
* Fix: bij grote selecties met duplicaten wordt “Geen kandidaat” niet meer gemeld voor media die al via hun duplicaatgroep zijn verplaatst.

= 1.3.1 =
* Fix: “Alles selecteren” selecteert alle treffers van het huidige filter; bulkacties worden in pakketten van 25 uitgevoerd.

= 1.3.0 =
* Analyse van het toegangslog (in de browser), kolom en filter “Verzoeken”, extra waarschuwing vóór quarantaine, CSV-kolommen.

= 1.2.2 =
* Fix: duplicaten worden bij het verplaatsen als groep behandeld; een bestand dat door een ander item wordt gebruikt, wordt niet meer verplaatst.

= 1.2.1 =
* Fix: duidelijkere melding met verwacht pad; ontbrekende bestanden worden gemarkeerd als “Bestand ontbreekt”.

= 1.2.0 =
* Sorteerbare tabelkoppen (server-side over alle treffers), bedienbaar met het toetsenbord.

= 1.1.0 =
* Quarantaine met herstellen en definitief verwijderen, filter “In quarantaine”, bulkacties, veiligheidscontroles.

= 1.0.0 =
* Eerste versie: scan, filters, zoeken, paginering, CSV-export, alleen-lezen.
