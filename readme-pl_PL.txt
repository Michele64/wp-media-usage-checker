=== Media Usage Checker ===
Contributors: michelechesi
Tags: media, nieużywane media, czyszczenie, biblioteka mediów, kwarantanna
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Wyświetla niepowiązane multimedia, pokazuje, gdzie są nadal używane, i opcjonalnie przenosi nieużywane pliki do kwarantanny.

== Description ==

Wyświetla wszystkie multimedia niepowiązane z żadnym wpisem i pokazuje dla każdego pliku, gdzie mimo to jest używany (treść, meta, opcje, Enfold itd.). Skanowanie jest tylko do odczytu; pliki są zmieniane wyłącznie po wyraźnym kliknięciu.

* Kwarantanna: przenoś kandydatów do chronionego folderu, przywracaj je lub usuwaj na stałe.
* Data dostępu i opcjonalne automatyczne czyszczenie nieużywanych multimediów, które nie były pobierane od X miesięcy (nigdy nie usuwa automatycznie).
* Analiza dziennika dostępu w przeglądarce: pokazuje, czy multimedia są nadal żądane (nie są zapisywane adresy IP ani user agenty).
* Duplikaty i wpisy bez pliku są wykrywane i chronione.

„Brak dopasowań” to wskazówka, nie dowód. Przed usunięciem zawsze utwórz kopię zapasową.

== Installation ==

1. Prześlij plik ZIP w Wtyczki → Dodaj nową → Wyślij wtyczkę na serwer i aktywuj go.
2. Otwórz Media → Usage Checker i uruchom skanowanie.
3. Przy przejściu ze starego folderu medien-verwendungspruefer najpierw dezaktywuj i usuń starą wersję; ustawienia i kwarantanna zostaną zachowane.

== Changelog ==

= 1.11.0 =
* Nowy przycisk „Pobierz, a następnie trwale usuń” w widoku kwarantanny: pakuje zaznaczone media (oryginały, rozmiary i kopie) do pliku ZIP, rozpoczyna pobieranie i przed usunięciem pyta jeszcze raz.

= 1.10.1 =
* Przed trwałym usunięciem mediów komunikat przypomina o kopii zapasowej uploads, jeśli zainstalowano UpdraftPlus.

= 1.10.0 =
* Gdy UpdraftPlus jest aktywny, nowy przycisk uruchamia kopię zapasową samego folderu uploads (zalecane przed trwałym usunięciem mediów). Działa w tle przez WP-Cron z ustawieniami magazynu UpdraftPlus; link otwiera stronę UpdraftPlus.

= 1.9.0 =
* Opcjonalne skanowanie frontendu: pobiera wszystkie publiczne typy treści, archiwa terminów/autorów/dat oraz znalezione arkusze stylów (w tym @import) i przeszukuje wyrenderowane dane wyjściowe pod kątem mediów. Znajduje media używane tylko przez motyw lub wtyczki. Automatyczne czyszczenie powtarza skanowanie frontendu, jeśli korzystało z niego ostatnie skanowanie ręczne.

= 1.8.2 =
* Dodano tłumaczenia: hiszpański, portugalski (Brazylia), niderlandzki, polski, japoński i chiński (uproszczony).

= 1.8.1 =
* Dodano link „Ustawienia” na liście wtyczek, który otwiera stronę wtyczki.

= 1.8.0 =
* Automatyczne aktualizacje przez wydania GitHub (Plugin Update Checker 6.x) ze zlokalizowanym oknem „Szczegóły”; angielski jest teraz językiem źródłowym (niemiecki, duński, włoski i francuski jako tłumaczenia); nazwa „Media Usage Checker”; slug, folder i domena tekstowa zmieniono na wp-media-usage-checker.

= 1.7.0 =
* Kandydaci, których nie można przenieść (duplikaty używanych elementów, brakujące pliki), są wykrywani i oznaczani; nowe akcje usuwania samego wpisu; uruchomienie automatyczne je pomija.

= 1.6.1 =
* Kafelki podsumowania na szerokich ekranach są w jednym rzędzie.

= 1.6.0 =
* Kafelek „Kandydaci” na żywo zlicza tylko nieużywane multimedia poza kwarantanną; nowy kafelek „Rozmiar kwarantanny”.

= 1.5.0 =
* Połączenie z „Medien-Aufräumer”: data dostępu, kolumna i filtr „Ostatni dostęp”, pole ustawień i opcjonalne automatyczne uruchamianie przez WP-Cron (tylko przenosi do kwarantanny, nigdy nie usuwa).

= 1.4.0 =
* Opcja wykluczenia folderu kwarantanny z kopii zapasowych UpdraftPlus.

= 1.3.2 =
* Poprawka: przy dużych zaznaczeniach z duplikatami nie jest już zgłaszane „Nie jest kandydatem” dla multimediów przeniesionych już przez grupę duplikatów.

= 1.3.1 =
* Poprawka: „Zaznacz wszystko” zaznacza wszystkie wyniki bieżącego filtru; akcje zbiorcze wykonywane są w paczkach po 25.

= 1.3.0 =
* Analiza dziennika dostępu (w przeglądarce), kolumna i filtr „Żądania”, dodatkowe ostrzeżenie przed kwarantanną, kolumny CSV.

= 1.2.2 =
* Poprawka: duplikaty są przy przenoszeniu traktowane jako grupa; plik używany przez inny wpis nie jest już przenoszony.

= 1.2.1 =
* Poprawka: wyraźniejszy komunikat z oczekiwaną ścieżką; brakujące pliki oznaczane są jako „Brak pliku”.

= 1.2.0 =
* Sortowalne nagłówki tabeli (po stronie serwera, dla wszystkich wyników), obsługa z klawiatury.

= 1.1.0 =
* Kwarantanna z przywracaniem i trwałym usuwaniem, filtr „W kwarantannie”, akcje zbiorcze, kontrole bezpieczeństwa.

= 1.0.0 =
* Pierwsza wersja: skanowanie, filtry, wyszukiwanie, paginacja, eksport CSV, tylko do odczytu.
