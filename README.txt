=== Evoklima – Gruppi prodotto 00_ ===

Versione 1.1.5: porta immagine e nome sopra il layer del tema, rendendo entrambi cliccabili verso la scheda del prodotto.

Plugin WooCommerce per sostituire gli snippet WPCode 28173, 28174 e 28175.

== Cosa fa ==

* Riconosce i prodotti padre dal prefisso SKU `00_`.
* Individua le varianti soprattutto tramite i tag Danea `FI_<codice>_*`.
  Esempio: `00_TZINCE` raggruppa i tag `FI_TZINCE_...`.
* Nasconde i figli dalle pagine Shop, categoria e tag prodotto.
* Estende la ricerca WooCommerce anche agli SKU e sostituisce una variante trovata con il padre del gruppo.
* Visualizza una tabella con le varianti nella scheda del prodotto padre.
* Nei risultati di ricerca conserva la scheda del padre e il suo link, senza trasformarla
  in una tabella orizzontale.

== Installazione sicura ==

1. Scarica il file ZIP e installalo da WordPress > Plugin > Aggiungi nuovo > Carica plugin.
2. Prima di attivarlo in produzione, crea un backup o provalo in staging.
3. Disattiva gli snippet WPCode 28173, 28174 e 28175.
4. Attiva questo plugin.
5. Verifica almeno: una ricerca per SKU, una categoria Shop e la scheda del prodotto `00_TZINCE`.

Non disattivare lo snippet 28176: gestisce il filtro laterale delle categorie e non fa parte di questo plugin.
Versione 1.1.7
--------------
La ricerca per SKU figlio sostituisce il risultato con il padre 00_ anche
quando non esiste un tag FI_. Il fallback è applicato soltanto quando il nome
del figlio inizia con il nome completo del padre 00_ (esempio: CA91 ->
00_Calpeda Cam). Il filtro del catalogo non rimuove più i figli durante una
ricerca, così il padre può essere trovato e visualizzato.

