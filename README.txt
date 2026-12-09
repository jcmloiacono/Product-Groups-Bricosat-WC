=== Evoklima – Gruppi prodotto 00_ ===
Stable tag: 1.4.2
Requires PHP: 8.0
Requires Plugins: WooCommerce
Testato con WordPress 7.2 e WooCommerce 11.3.1.

== Funzionalità ==

* Raggruppa le varianti Danea per prodotto padre in catalogo, ricerca e scheda prodotto. Riconosce gli SKU padre con prefisso 00_ o suffisso _00 e usa i tag Danea e i nomi per individuare le varianti.
* La ricerca per SKU di una variante porta al gruppo, dove il cliente può impostare quantità e confezione per ogni articolo.
* In WooCommerce → Confezioni Danea si registrano codice, descrizione e supplemento unitario. Nel campo Libero 1 di Danea si indicano i codici disponibili per l'articolo, ad esempio BC1;BC2;B1.
* La scheda prodotto mostra quantità e subtotali di ogni riga già nel carrello. Il cambio di confezione si salva automaticamente. La scelta Senza confezione usa il prezzo base.
* Il dettaglio dell'ordine mostra la confezione finale su ogni riga interessata e conserva gli importi registrati al checkout.
* Nell'esportazione ordini di Raneri Danea, le righe con una confezione includono una nota nel formato codice confezione-codice prodottoXPzquantità, ad esempio BC1-GG3\4MFXPz5.
* Per i Gomiti Ottone Giallo MF con titolo Danea generico, la misura ricavata dallo SKU compare anche nel carrello e nel checkout. I nuovi ordini salvano il titolo completo.

== Installazione e aggiornamento ==

1. Installa e attiva WooCommerce.
2. In WordPress, apri Plugin → Aggiungi nuovo → Carica plugin e seleziona il file ZIP. Se aggiorni un'installazione esistente, mantieni la cartella evoklima-00-product-groups.
3. Il file principale è bricosat-product-groups.php. Se WordPress ha già attivato il plugin con il nome precedente, il caricatore evoklima-00-product-groups.php trasferisce l'attivazione al nuovo file al primo caricamento.
4. Per una nuova installazione, attiva Evoklima – Gruppi prodotto 00_.
5. Se il sito usa ancora gli snippet WPCode 28173, 28174 e 28175 per il raggruppamento, disattivali. Lo snippet 28176 gestisce il filtro laterale delle categorie.
6. Verifica una ricerca per SKU, una categoria del negozio e una scheda con più confezioni.

== Struttura ==

* bricosat-product-groups.php — ingresso del plugin e registrazione dei moduli.
* includes/ — catalogo e ricerca, carrello, confezioni Danea e integrazione con WooCommerce.
* templates/ — viste della scheda, dei risultati di ricerca e del pannello Confezioni Danea.
* assets/css/ e assets/js/ — stili e interazioni del browser.
