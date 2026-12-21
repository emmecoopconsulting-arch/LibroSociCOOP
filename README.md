# Libro Soci COOP

Mini gestionale Laravel + Filament per il libro soci di una cooperativa sociale.

## Protocollo dei rapportini di lavoro

Ogni nuovo rapportino riceve al salvataggio un protocollo automatico nel formato
`RI-2026-000001`. L'anno corrisponde all'inserimento, anche per interventi retrodatati.
Il progressivo riparte ogni anno e viene assegnato con un contatore nel database
protetto da transazione e blocco della riga per gli inserimenti contemporanei.
Il protocollo non si modifica dal modulo e rimane invariato agli aggiornamenti.
I protocolli preesistenti vengono conservati; alla prima assegnazione annuale il
contatore prosegue dopo il massimo numero esistente nel formato `RI-ANNO-NUMERO`.
La cancellazione di un nuovo rapportino non rende nuovamente disponibile il numero.
La sequenza puo presentare salti in caso di salvataggi non completati.

Dopo l'aggiornamento eseguire `php artisan migrate --force` per creare la tabella
dei contatori prima di inserire nuovi rapportini. Verifica dedicata:
`php artisan test --filter='WorkReportProtocolTest|WorkAssignmentTest'`.

## Stack

- Laravel 13
- Filament 5 Admin Panel
- MySQL/MariaDB in produzione
- DomPDF per PDF da template Blade
- PhpSpreadsheet per export Excel
- matteocontrini/comuni-json per dataset pubblico comuni/codici catastali
- Spatie Permission per ruoli `amministratore` e `operatore`
- Spatie Activitylog e tabella `socio_changes` per storico variazioni

## Installazione

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configurare MySQL/MariaDB in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=libro_soci_coop
DB_USERNAME=root
DB_PASSWORD=
```

Poi eseguire:

```bash
php artisan migrate --seed
php artisan serve
```

Per la distribuzione locale delle buste paga sono richiesti Tesseract, il modello
italiano e Poppler:

```bash
# Debian/Ubuntu
sudo apt install tesseract-ocr tesseract-ocr-ita poppler-utils qpdf

# macOS con Homebrew
brew install tesseract tesseract-lang poppler
```

L'immagine Docker include già queste dipendenze.

Pannello admin: `http://127.0.0.1:8000/admin`

Al primo accesso il pannello mostra il setup iniziale per impostare nome utente e password amministratore. Questi valori sostituiscono le credenziali tecniche create dal seed.

## Docker

Per avviare l'app su un altro PC basta avere Docker installato, scaricare i file `docker-compose.yml` e `update.bat`, poi eseguire:

```bash
docker compose up -d
```

L'app sarà disponibile su:

```text
http://localhost:8000/admin
```

Il database MySQL è esposto sulla porta locale `3307` e i dati vengono salvati nel volume Docker `mysql_data`.
Al primo avvio il container genera la chiave Laravel, esegue le migrazioni e prepara l'utente amministratore iniziale. Aprendo il pannello viene richiesto di impostare nome utente e password definitivi.

La chiave di cifratura dell'applicazione viene conservata nel volume Docker `app_storage`, così le credenziali S3 e SMTP salvate nelle impostazioni restano leggibili dopo il riavvio o l'aggiornamento del container. `update.bat` salva inoltre nel file `.env` dell'installazione la chiave delle versioni precedenti prima di sostituire il container. Il file `.env` non deve essere cancellato o condiviso.

Comandi utili:

```bash
docker compose exec app php artisan comuni:import --source=comuni-json
docker compose exec app php artisan test
docker compose down
docker compose down -v
```

`docker compose down -v` elimina anche database e file persistenti salvati nei volumi.

### Pubblicazione immagine Docker

Le immagini Docker vengono pubblicate automaticamente su GitHub Container Registry:

```text
ghcr.io/emmecoopconsulting-arch/librosocicoop:latest
```

Il workflow `.github/workflows/docker-image.yml` costruisce e pubblica l'immagine a ogni push su `main`.

Se l'app deve essere installata senza login GitHub sui PC degli utenti, rendere pubblico il package GHCR dalle impostazioni del package su GitHub. In alternativa, eseguire prima `docker login ghcr.io` su ogni PC.

### Aggiornamento su Windows con Docker

Per aggiornare applicazione e container basta eseguire dalla cartella dove si trova `docker-compose.yml`:

```bat
update.bat
```

Lo script scarica l'ultima immagine Docker pubblicata su GitHub, riavvia il container, applica le migrazioni e pulisce la cache.
Sulle vecchie installazioni Windows lo script può continuare a essere usato manualmente.

### Aggiornamento da Portainer

Le immagini pubblicate contengono l'identificativo del commit GitHub con cui sono
state costruite. La pagina `Sistema > Aggiornamenti` confronta questa versione con
l'ultima build Docker completata con successo e abilita il pulsante solo quando è
disponibile un'immagine più recente.

Per collegare il pulsante al redeploy dello stack, creare un webhook dello stack in
Portainer e aggiungere l'URL alle variabili dello stack:

```dotenv
UPDATE_WEBHOOK_URL=https://portainer.example/api/stacks/webhooks/ID_WEBHOOK
```

Se Portainer usa un certificato locale non riconosciuto dal container, è possibile
disabilitare la verifica solo sulla rete interna:

```dotenv
UPDATE_VERIFY_TLS=false
```

Il webhook di stack è disponibile nelle edizioni di Portainer che includono questa
funzionalità. L'URL è un segreto e non deve essere pubblicato nel repository o
mostrato agli utenti. Dopo aver aggiunto la variabile è necessario ricreare una
volta il container applicativo da Portainer. Le installazioni precedenti alla
versionatura dell'immagine richiedono inoltre un primo aggiornamento manuale.

## Import comuni

Dataset pubblico completo, consigliato per abilitare il calcolo del luogo di nascita da codice fiscale:

```bash
php artisan comuni:import --source=comuni-json
```

CSV:

```bash
php artisan comuni:import storage/app/comuni.csv --delimiter=";"
```

Excel:

```bash
php artisan comuni:import storage/app/comuni.xlsx
```

Intestazioni riconosciute:

- `progressivo`
- `denominazione comune`, `denominazione italiana`, `denominazione`, `nome` oppure `comune`
- `ripartizione geografica`
- `regione`
- `provincia/unità territoriale`, `provincia`, `denominazione provincia` oppure `sigla provincia`
- `codice catastale`, `codice belfiore`, `belfiore` oppure `codice`

## Funzioni principali

- Anagrafica soci con soft delete, filtri per tipologia/stato e validazioni.
- Codice socio automatico nel formato `SOC-0001`.
- Codice fiscale formalmente validato con calcolo data nascita e luogo nascita tramite codice catastale, inclusa decodifica omocodia.
- Vista “Libro soci” filtrata sui soli soci attivi.
- Export libro soci in PDF ed Excel.
- Verbali di ammissione collegati al socio, generati da Blade e salvati in `storage/app/private/verbali`.
- Pagina Filament “Gestione Verbali” per generazione singola o massiva dei verbali mancanti.
- Storico modifiche su tabella dedicata e activity log.
- Distribuzione buste paga da PDF unico con OCR Tesseract locale, revisione
  manuale delle associazioni e invio tramite Amazon SES o SMTP tradizionale.

## Verifica

```bash
php artisan test
./vendor/bin/pint
```

## Bonifica quote dei soci in recesso

Per lo stato `recesso`, quota sociale e capitale versato sono sempre azzerati
al salvataggio. La regola si applica a modifiche manuali e massive, importazioni,
variazioni di recesso e cessazioni del rapporto di lavoro che impostano lo stato
di recesso. Il capitale sociale esclude inoltre questi soci dal riepilogo.
Gli altri stati mantengono il comportamento precedente.

La migrazione `2026_10_16_000001_zero_recesso_share_capital` bonifica i soci già
in recesso con importi residui, inclusi quelli nel cestino. Si applica con
`php artisan migrate --force`, automaticamente durante l'aggiornamento Docker.
Ogni socio viene aggiornato in transazione, con controllo dello stato sotto lock.
Gli importi precedenti sono conservati in `socio_changes` e nel registro attività
con evento `bonifica_recesso`. La bonifica può riprendere senza duplicare rettifiche
e lascia intatti anagrafica, date di uscita, verbali e documenti.

Le nuove variazioni conservano quota e capitale negli snapshot prima/dopo.
I riepiloghi dei verbali di uscita usano il capitale precedente al recesso;
per le variazioni storiche prive di snapshot finanziario viene usato, quando
disponibile, l'importo precedente al primo azzeramento registrato dopo la variazione.
I PDF già archiviati non vengono rigenerati dalla bonifica.

L'azzeramento corregge il capitale attuale: non registra un pagamento di rimborso.
Il rollback della migrazione non ripristina gli importi, per evitare di
riattribuire capitale ai soci in recesso; gli originali restano nello storico.

Test mirati:

```bash
php artisan test --filter='RecessoCapitalTest|LibroSociTest|SocioExcelImportServiceTest'
```

## Gestione visite mediche

La pagina **Soci > Visite mediche** riepiloga i soci ordinari attivi: nessuna
visita, visita scaduta, in scadenza e in corso di validità. La soglia di avviso è
quella configurata nelle impostazioni; una visita che scade oggi rientra tra
quelle in scadenza. Il filtro PDF mostra le ultime visite registrate senza
certificato allegato. I filtri permettono di consultare anche altre tipologie e
stati del socio. La situazione usa la data della visita più recente, con l'ID
come criterio in caso di visite nello stesso giorno.

Si possono registrare visite per più soci, indicare la scadenza del certificato
(se omessa, un anno dalla visita), modificare date e note e caricare/sostituire il
PDF. Lo storico completo di ogni socio è disponibile nella sua scheda.

Ogni PDF è collegato automaticamente ai **Documenti** del socio con tipo
**Visita medica**; date, note e file vengono aggiornati dalla visita. Questi
allegati si gestiscono dalla visita per mantenerli coerenti. La rimozione del
PDF o della visita elimina il collegamento, conservando il file originale.

La migrazione `2026_09_11_000001_link_medical_visit_documents` crea anche gli
allegati per tutte le visite storiche con un percorso PDF, inclusi i soci non
più attivi. Riutilizza i file privati esistenti senza copiarli e può riprendere
il recupero senza duplicare i collegamenti. Le visite prive di PDF restano
segnalate come tali: non viene generato un certificato sostitutivo.
La migrazione si applica con `php artisan migrate` (automaticamente negli
aggiornamenti Docker).

Nelle tabelle del riepilogo, dello storico generale, del dettaglio di una
registrazione e dello storico del socio è disponibile **Esporta Excel**.
Il file `.xlsx` include tutte le righe corrispondenti ai filtri e alla ricerca
applicati, anche oltre la pagina corrente, nell'ordine scelto e con le sole
colonne visibili. Le date sono celle Excel ordinabili, la presenza del PDF è
indicata con Sì/No e le note vengono esportate per intero. Il file contiene
l'elenco, senza incorporare i PDF. Intestazioni bloccate e filtri Excel sono
inclusi anche quando l'elenco è vuoto.
