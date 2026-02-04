# Estrazioni Fantacalcio

Applicazione web per l'estrazione casuale di giocatori dalle rose del fantacalcio. Carica un file XLSX con le rose della tua lega e estrai casualmente i giocatori da ogni squadra con animazioni coinvolgenti.

## Funzionalità

- **Caricamento XLSX**: Supporta file Excel (.xlsx, .xls) con il formato standard delle rose fantacalcio
- **Parsing intelligente**: Riconosce automaticamente la struttura a 2 colonne del file
- **Configurazione flessibile**: Scegli quanti giocatori estrarre per ogni ruolo (P, D, C, A)
- **Giocatori forzati**: I giocatori con asterisco (non più in campionato) vengono sempre inclusi
- **Animazione sequenziale**: Estrazione animata squadra per squadra con effetto flickering
- **Interfaccia italiana**: UI completamente in italiano

## Requisiti

- PHP 8.2+
- Composer
- Node.js 18+
- npm

## Installazione

```bash
# Clona il repository
git clone https://github.com/MarcoCazzaro/estrazioni-fantacalcio.git
cd estrazioni-fantacalcio

# Installa le dipendenze PHP
composer install

# Installa le dipendenze Node.js
npm install

# Copia il file di configurazione
cp .env.example .env

# Genera la chiave dell'applicazione
php artisan key:generate

# Compila gli asset frontend
npm run build
```

## Utilizzo

### Avvio del server di sviluppo

```bash
# Avvia il server Laravel
php artisan serve

# In un altro terminale, avvia Vite per hot-reload (opzionale)
npm run dev
```

Visita `http://localhost:8000` nel browser.

### Formato del file XLSX

Il file XLSX deve seguire questo formato:

- **Righe 1-4**: Intestazione (titolo lega, URL, note)
- **Dalla riga 5**: Squadre disposte in blocchi di 2 colonne
- **Ogni blocco squadra**:
  - Riga 1: Nome squadra | Crediti rimasti
  - Riga 2: Vuota
  - Righe 3-27: Giocatori nel formato `R Nome | Squadra Costo`
    - R = Ruolo (P, D, C, A)
    - I giocatori con `*` prima del nome sono marcati come "non più in campionato"

Esempio di riga giocatore:
```
P Donnarumma | Psg 15
D *Acerbi | Int 10
```

### Configurazione estrazione

- **Portieri (P)**: da 1 a 3
- **Difensori (D)**: da 1 a 8
- **Centrocampisti (C)**: da 1 a 8
- **Attaccanti (A)**: da 1 a 6

I giocatori con asterisco vengono sempre inclusi nell'estrazione (sono "forzati").

## Stack Tecnologico

- **Backend**: Laravel 12
- **Frontend**: Vue.js 3 con Inertia.js
- **Styling**: Tailwind CSS
- **Parsing XLSX**: PhpSpreadsheet
- **Testing**: Pest

## Sviluppo

```bash
# Avvia ambiente di sviluppo completo
composer run dev

# Esegui i test
php artisan test

# Formatta il codice PHP
vendor/bin/pint

# Lint del codice TypeScript/Vue
npm run lint
```

## Licenza

MIT License
