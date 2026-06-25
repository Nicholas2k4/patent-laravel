# Patent Generator

Laravel app that generates patent draft documents (DOCX) from form input via a backend patent/LLM API. Jobs run on a queue, so a queue worker must be running for drafts to process.

## Requirements

- PHP 8.1+
- Composer
- MySQL
- A reachable Patent LLM API backend (URL + token)

## Setup

```bash
# 1. Install dependencies
composer install

# 2. Create your env file
cp .env.example .env

# 3. Generate the app key
php artisan key:generate
```

### Fill in secrets in `.env`

Before running, set these values in `.env`:

| Variable | Description |
|----------|-------------|
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection credentials |
| `PATENT_LLM_API_URL` | URL of the Patent LLM API backend (main flow) |
| `PATENT_LLM_API_TOKEN` | Auth token for the Patent LLM API |
| `PATENT_API_URL` | URL of the legacy patent API (only for the `/patent` flow) |
| `PATENT_API_TOKEN` | Auth token for the legacy patent API |

`APP_KEY` is set automatically by `php artisan key:generate`.

### Database

```bash
# Create the database named in DB_DATABASE, then:
php artisan migrate
```

### DOCX templates

DOCX templates live in `storage/templates/`. Make sure `template_paten.docx` exists there before generating documents.

## Run

Two processes are needed — the web server **and** the queue worker.

```bash
# Terminal 1 — web server
php artisan serve
```

```bash
# Terminal 2 — queue worker (required; jobs won't process without it)
php artisan queue:work
```

Then open: http://localhost:8000

The app redirects to the LLM patent flow at `/patents-llm` (login required).
