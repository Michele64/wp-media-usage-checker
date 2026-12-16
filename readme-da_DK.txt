=== Media Usage Checker ===
Contributors: michelechesi
Tags: medier, ubrugte medier, oprydning, mediebibliotek, karantæne
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Viser ikke-tilknyttede medier, hvor de stadig bruges, og flytter valgfrit ubrugte filer til en karantæne.

== Description ==

Viser alle medier, der ikke er knyttet til et indlæg, og hvor hver fil stadig bruges (indhold, meta, indstillinger, Enfold m.m.). Scanningen er skrivebeskyttet; filer ændres kun efter et udtrykkeligt klik.

* Karantæne: flyt kandidater til en låst mappe, gendan dem eller slet dem permanent.
* Adgangsdato og valgfri automatisk oprydning af medier, der er ubrugte og ikke har været tilgået i X måneder (sletter aldrig automatisk).
* Analyse af adgangslog i browseren: viser, om medier stadig hentes (der gemmes ingen IP-adresser eller user agents).
* Dubletter og poster uden fil genkendes og beskyttes.

„Ingen fundsteder“ er et fingerpeg, ikke et bevis. Tag altid en sikkerhedskopi, før du sletter.

== Installation ==

1. Upload ZIP-filen under Plugins → Tilføj nyt → Upload plugin, og aktivér den.
2. Åbn Medier → Medie-brugskontrol, og start scanningen.
3. Hvis du opgraderer fra den gamle mappe medien-verwendungspruefer, skal du først deaktivere og slette den version; indstillinger og karantæne bevares.

== Changelog ==

= 1.11.0 =
* Ny knap “Download, og slet derefter permanent” i karantænevisningen: pakker de markerede medier (originaler, størrelser og sikkerhedskopier) i en ZIP-fil, starter downloadet og spørger igen, før der slettes.

= 1.10.1 =
* Før medier slettes permanent, minder en note om at tage en uploads-sikkerhedskopi, hvis UpdraftPlus er installeret.

= 1.10.0 =
* Hvis UpdraftPlus er aktivt, starter en ny knap en sikkerhedskopi af kun uploads-mappen (anbefales før medier slettes permanent). Den kører i baggrunden via WP-Cron med dine UpdraftPlus-lagerindstillinger; et link åbner UpdraftPlus-siden.

= 1.9.0 =
* Valgfri frontend-scanning: henter alle offentlige indholdstyper, term-/forfatter-/datoarkiver og de stylesheets, der findes dér (inkl. @import), og gennemsøger det gengivne output efter medier. Finder medier, der kun bruges i tema- eller plugin-output. Den automatiske oprydning gentager frontend-scanningen, hvis den seneste manuelle scanning brugte den.

= 1.8.2 =
* Tilføjet oversættelser: spansk, portugisisk (Brasilien), hollandsk, polsk, japansk og kinesisk (forenklet).

= 1.8.1 =
* Tilføjet et link „Indstillinger“ i pluginlisten, der åbner plugin-siden.

= 1.8.0 =
* Automatiske opdateringer via GitHub-udgivelser (Plugin Update Checker 6.x) med lokaliseret „Se detaljer“-popup; engelsk er nu kildesproget (tysk, dansk, italiensk og fransk som oversættelser); visningsnavn „Media Usage Checker“; slug, mappe og tekstdomæne omdøbt til wp-media-usage-checker.

= 1.7.0 =
* Kandidater, der ikke kan flyttes (dubletter af brugte poster, manglende filer), genkendes og markeres; nye handlinger til kun at slette posten; den automatiske kørsel springer dem over.

= 1.6.1 =
* Oversigtsfelterne vises i én række på brede skærme.

= 1.6.0 =
* Feltet „Kandidater“ tæller live kun ubrugte medier uden for karantænen; nyt felt „Karantænens størrelse“.

= 1.5.0 =
* Sammenlagt med „Medien-Aufräumer“: adgangsdato, kolonne og filter „Sidste adgang“, indstillingsboks og valgfri automatisk kørsel via WP-Cron (flytter kun til karantæne, sletter aldrig).

= 1.4.0 =
* Mulighed for at udelukke karantænemappen fra UpdraftPlus-sikkerhedskopier.

= 1.3.2 =
* Rettelse: store valg med dubletter melder ikke længere „Ikke en kandidat“ for medier, der allerede er flyttet via deres dublet-gruppe.

= 1.3.1 =
* Rettelse: „Vælg alle“ markerer alle fund i det aktuelle filter; massehandlinger kører i pakker á 25.

= 1.3.0 =
* Analyse af adgangslog (i browseren), kolonne og filter „Hentninger“, ekstra advarsel før karantæne, CSV-kolonner.

= 1.2.2 =
* Rettelse: dubletter behandles som en gruppe ved flytning til karantæne; en fil, der stadig bruges af en anden post, flyttes ikke længere.

= 1.2.1 =
* Rettelse: tydeligere meddelelse med forventet sti; manglende filer markeres som „Fil mangler“.

= 1.2.0 =
* Sorterbare tabeloverskrifter (på serveren på tværs af alle fund), kan betjenes med tastatur.

= 1.1.0 =
* Karantæne med gendannelse og permanent sletning, filter „I karantæne“, massehandlinger, sikkerhedskontroller.

= 1.0.0 =
* Første version: scanning, filtre, søgning, sidetal, CSV-eksport, skrivebeskyttet.

