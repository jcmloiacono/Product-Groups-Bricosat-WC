# Bricosat – Gruppi prodotto e Confezioni

## English

A WooCommerce plugin for organizing related products imported from Danea Easyfatt. It presents product families together in the catalog and provides a table for choosing individual items on the product page.

This is a store-specific implementation for Bricosat. Its grouping rules, metadata and parts of its presentation reflect that store's catalog and WoodMart setup.

### Features

- Identifies designated parent products by SKU and associates related items using product titles and Danea tags.
- Groups eligible products in catalog and search results, including searches by SKU.
- Displays related items in a product table, with quantities, availability and cart actions.
- Manages packaging options and per-unit surcharges through a WooCommerce administration screen.
- Reads packaging codes from imported Danea product metadata and records the selected option on the order.
- Adds saved packaging and box notes to order XML through the Easyfatt Sync export filter.

### Requirements and setup

Requires WordPress, WooCommerce and PHP 8.0 or later. Some display integrations are specific to the WoodMart theme. The plugin expects catalog conventions and imported metadata used by the original store, so compatibility with another catalog or theme must be checked before use.

1. Back up the site and test in a staging environment.
2. Place the files in `wp-content/plugins/bricosat-product-group/`, or install a ZIP containing that folder. When replacing an installation in `evoklima-00-product-groups`, deactivate the old copy before activating the new one. Packaging settings are stored in the WordPress database.
3. Activate WooCommerce and then the plugin.
4. Configure packaging codes, descriptions and surcharges under **WooCommerce > Confezioni Danea**. Product packaging codes are read from `meta_easyfatt_libero_1`.
5. Check catalog visibility, SKU search, grouped products, cart totals and orders against the store's data before production use.

The existing `README.txt` describes the original store's migration from specific WPCode snippets. Those instructions apply to that installation and should not be assumed to apply to other sites.

## Italiano

Plugin WooCommerce per organizzare prodotti correlati importati da Danea Easyfatt. Presenta le famiglie di prodotti nel catalogo e mostra una tabella per scegliere i singoli articoli nella scheda prodotto.

È una soluzione personalizzata per il negozio Bricosat. Le regole di raggruppamento, i metadati e parte della presentazione riflettono il catalogo e la configurazione WoodMart del negozio.

### Funzionalità

- Riconosce i prodotti padre tramite SKU e associa gli articoli correlati usando titoli e tag Danea.
- Raggruppa i prodotti idonei nel catalogo e nei risultati di ricerca, incluse le ricerche per SKU.
- Mostra una tabella degli articoli correlati con quantità, disponibilità e azioni per il carrello.
- Gestisce le confezioni e i supplementi unitari da una schermata di amministrazione WooCommerce.
- Legge i codici delle confezioni dai metadati importati da Danea e registra l'opzione scelta nell'ordine.
- Aggiunge le note di confezioni e box salvate al file XML degli ordini tramite il filtro di esportazione di Easyfatt Sync.

### Requisiti e configurazione

Sono necessari WordPress, WooCommerce e PHP 8.0 o successivo. Alcune integrazioni grafiche sono specifiche del tema WoodMart. Il plugin si basa sulle convenzioni e sui metadati importati del negozio originale: prima di usarlo altrove occorre verificarne la compatibilità con il catalogo e il tema.

1. Esegui un backup e verifica il plugin in un ambiente di staging.
2. Inserisci i file in `wp-content/plugins/bricosat-product-group/`, oppure installa uno ZIP con quella cartella. Se sostituisci un'installazione in `evoklima-00-product-groups`, disattiva la copia precedente prima di attivare quella nuova. Le impostazioni delle confezioni sono salvate nel database di WordPress.
3. Attiva WooCommerce e poi il plugin.
4. Configura codici, descrizioni e supplementi in **WooCommerce > Confezioni Danea**. I codici associati ai prodotti vengono letti da `meta_easyfatt_libero_1`.
5. Prima dell'uso in produzione, verifica visibilità del catalogo, ricerca per SKU, raggruppamenti, totali del carrello e ordini con i dati del negozio.

Il file `README.txt` esistente descrive la migrazione da specifici snippet WPCode del negozio originale. Quelle istruzioni riguardano tale installazione e non sono necessariamente applicabili ad altri siti.
