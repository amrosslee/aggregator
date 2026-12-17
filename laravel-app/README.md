# Aggregator

Aggregator is a Laravel flight-search backend that queries multiple flight providers and exposes normalized search results through JSON API routes. It also includes customer registration/login, preference models, and public configuration data for countries, cities, airports, and airlines.

## Primary Features

- Search flights across configured providers:
  - Kiwi
  - Aviasales / SuperWings
  - GoToGate and supported GoToGate brands
- Merge and return provider responses as JSON flight resources.
- Customer registration and login using Laravel Sanctum tokens.
- Customer profile and preference models for language, country, and currency.
- Localized country, city, airport, and airline configuration from Travelpayouts.
- Docker-based development stack with nginx, PHP-FPM, MySQL, and Redis.

## Tech Stack

| Area | Technology |
| --- | --- |
| Backend | PHP 8.1+; Laravel 10.48.8 |
| Authentication | Laravel Sanctum 3.3.3 |
| HTTP | Guzzle / Laravel HTTP client |
| Frontend assets | Vite 5, Axios, Laravel Vite Plugin |
| Views | Blade |
| Databases | MySQL 8.0 for Docker; SQLite is included for local use |
| Cache and queues | Redis 7; Laravel cache/session/queue configuration |
| Web server | nginx 1.27 with PHP-FPM |
| Containers | Docker and Docker Compose |
| Testing | PHPUnit/Pest configuration; Laravel artisan test runner |
| Formatting | Laravel Pint |

The repository Docker image uses PHP 8.4 for both development and production targets.

## Major Direct Dependencies

PHP dependencies are declared in `composer.json`:

- `laravel/framework` 10.10 range
- `laravel/sanctum` 3.3 range
- `laravel/socialite` 5.13 range
- `laravel/tinker` 2.8 range
- `guzzlehttp/guzzle` 7.2 range
- `f9webltd/laravel-api-response-helpers` 2.0 range
- `nafezly/payments` development master
- `nnjeim/world` 1.1 range
- `laravel/pint`, Pest, PHPUnit-related packages, Mockery, Faker, Sail, Pail, and collision for development and testing

JavaScript dependencies are declared in `package.json`:

- Axios 1.6 range
- Vite 5 range
- Laravel Vite Plugin 1.0 range

There is no committed npm lock file.

## Project Structure

```text
laravel-app/
├── app/
│   ├── Http/Controllers/Api/V1/  # JSON API controllers
│   ├── Http/Requests/            # Route input validation
│   ├── Http/Resources/           # Flight and customer JSON resources
│   ├── Models/                   # Customer, user, country, currency, and language models
│   ├── Services/                 # Kiwi, Aviasales, and GoToGate integrations
│   └── Interfaces/               # Shared search provider contract
├── config/weghat-settings.php    # Enabled providers and GoToGate brand configuration
├── database/
│   ├── migrations/
│   ├── factories/
│   ├── seeders/
│   └── database.sqlite
├── resources/                    # Blade views and Vite assets
├── routes/api.php                # JSON API routes
├── routes/web.php                # Web routes
└── tests/                        # PHPUnit/Pest-style unit and feature tests
docker-compose.yml                # Development nginx, PHP-FPM, MySQL, and Redis stack
Dockerfile                        # Development and production PHP-FPM stages
Makefile                          # Common Docker Compose commands
```

## Prerequisites

For Docker development:

- Docker Engine
- Docker Compose v2

For local PHP development:

- PHP 8.1 or newer
- Composer 2
- Node.js and npm
- A MySQL or SQLite database
- Redis when Redis-backed features are enabled

The PHP Docker image installs `pdo_mysql`, `intl`, `zip`, `bcmath`, `opcache`, `pcntl`, and `redis`.

## Docker Setup

Run all Docker commands from the repository root.

```bash
make setup
```

This command:

1. Copies `laravel-app/.env.example` to `laravel-app/.env` if needed.
2. Builds the Docker image.
3. Installs Composer dependencies.
4. Generates `APP_KEY` if it is missing.
5. Starts the stack.

The application is available at `http://localhost:8000`, and the Vite development server is available at `http://localhost:5173`. MySQL is exposed on port `3306` and Redis is internal to the Compose network.

Useful Docker commands:

```bash
make up       # Build and start services
make down     # Stop services
make logs     # Follow app and nginx logs
make shell    # Open a shell in the app container
make node-shell # Open a shell in the Node/Vite container
make test     # Run php artisan test in the app container
make fresh    # Recreate the database volume and start fresh
```

Or use Docker Compose directly:

```bash
docker compose up -d --build
docker compose exec app bash
docker compose down
```

## Local PHP and Asset Setup

From `laravel-app/`:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

The Vite development server can be run separately:

```bash
npm run dev
```

The committed Composer `setup` script performs a similar first-time setup:

```bash
composer run setup
```

It installs Composer and npm dependencies, creates `.env`, generates `APP_KEY`, runs migrations, and builds frontend assets.

## Environment Configuration

Start with `laravel-app/.env.example`. At minimum, configure:

```dotenv
APP_NAME=Aggregator
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=

CACHE_DRIVER=file
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

Flight-provider settings read the following environment variables:

```dotenv
KIWI_META_SEARCH_API_KEY=
AVIASALES_TOKEN=
AVIASALES_PARTNER_ID=
GOTOGATE_TOKEN=
GOTOGATE_USERNAME=
GOTOGATE_PASSWORD=
```

Do not commit real provider credentials. The repository's provider configuration should be reviewed before enabling external searches.

## Development Commands

```bash
cd laravel-app
php artisan serve     # Laravel development server
npm run dev           # Vite development server
npm run build         # Production asset build
php artisan migrate   # Apply database migrations
php artisan migrate:fresh --seed
php artisan route:list
php artisan pail
```

The `composer dev` script is declared as `php artisan dev`; use it only if the installed Laravel environment provides that command.

## Testing and Linting

```bash
cd laravel-app
composer test
php artisan test
./vendor/bin/pint --test
./vendor/bin/pint
```

`phpunit.xml` defines Unit and Feature suites and uses the in-memory-style Laravel test cache/session settings. The committed tests currently contain basic application and unit smoke tests.

The Docker equivalent is:

```bash
make test
# or
docker compose exec app php artisan test
```

## Production

Build the production PHP-FPM image from the repository root:

```bash
docker build --target prod -t aggregator-app:prod .
```

The `prod` stage:

- Installs Composer dependencies without development packages.
- Copies the application into the image.
- Uses PHP-FPM as the process.
- Enables PHP OPcache.
- Runs as `www-data`.

A complete production deployment still requires a suitable nginx or reverse proxy, database and Redis services, environment variables, migrations, persistent storage, and TLS termination. This repository provides a development nginx service but no production Compose configuration.

Example container runtime commands:

```bash
docker run --rm aggregator-app:prod php artisan config:cache
docker run --rm aggregator-app:prod php artisan route:cache
docker run --rm aggregator-app:prod php artisan migrate --force
```

Review application secrets and provider credentials before running these commands in an environment.

## API Routes

All Laravel API routes are prefixed with `/api`.

| Method | Route | Description |
| --- | --- | --- |
| `POST` | `/api/login` | Authenticate a customer and return a customer resource plus a Sanctum token. Requires `email`, `password`, and `device_name`. |
| `POST` | `/api/register` | Register or identify a customer and return a customer resource plus a Sanctum token. Requires `name`, `email`, `password`, and `device_name`; phone fields and gender are optional. |
| `GET` | `/api/v1/search` | Aggregate flight search results from providers enabled in `config/weghat-settings.php`. |
| `GET` | `/api/v1/configs/{locale?}` | Return country, city, airport, and airline JSON from Travelpayouts. Defaults to `en`. |

Example search request:

```http
GET /api/v1/search?fly_from=LON&fly_to=CAI&date_from=2026-06-01&date_to=2026-06-30&is_direct=false&curr=USD&lang=en&adults=1&children=0&infants=0&class=E&limit=30
```

The search form accepts additional optional values including `return_from`, `return_to`, `partner_market`, `locale`, `price_from`, `price_to`, `select_airlines`, and `sort`. Provider implementations use a combination of the submitted values and provider-specific defaults.

The web route `/` renders the Laravel welcome view.

## Configuration Notes

- Enabled flight providers are listed in `config/weghat-settings.php`.
- GoToGate supported countries, languages, currencies, and brand logos are configured in the same file.
- The provider services read credentials from environment variables with `env()`.
- The configured database is MySQL in Docker and MySQL by default in `.env.example`.
- `database/database.sqlite` is committed, but Docker migrations use MySQL.
- `phpunit.xml` disables database configuration overrides by default; enable SQLite or MySQL settings explicitly if tests need database access.
- `vite.config.js` imports `@tailwindcss/vite`, but that package is not declared in `package.json`, and no npm lock file is committed. `npm run build` may require the missing package to be added or the Vite configuration to be corrected.
- The composer manifest declares Pest 5.3, but the committed lock file does not contain Pest and currently resolves Laravel/PHP dependencies to Laravel 10.48.8. Use `composer install` and review manifest/lock consistency before relying on declared Pest tooling.
- Provider credentials and tokens must be supplied separately; never commit real values.
- A provider access token and sample payment-provider credentials may appear in configuration/source files. Review and rotate any token or credential that should not be public.

## Known Setup Caveats

- Running PHP outside Docker requires PHP extensions for the selected database plus `intl`, `zip`, `bcmath`, and Redis if those features are used.
- Docker uses UID/GID `1000:1000` by default. Set `UID` and `GID` in a `.env` file next to `docker-compose.yml` when needed.
- `make setup` and the Docker migration service run migrations but do not seed the database.
- The local `.env.example` uses `mailpit` for SMTP and placeholder mail settings.
- The current route and service configuration includes provider-specific and in-progress sections; not every provider or payment route is active.
- The checked-in `vendor/` directory should not be treated as a substitute for a reproducible Composer install.

## Contributing

1. Create a branch from the repository's current default branch.
2. Keep changes focused and follow existing Laravel naming and directory conventions.
3. Update migrations, seeders, configuration, and README documentation when behavior changes.
4. Add or update feature/unit tests for new behavior.
5. Run `composer test`, Pint, and asset builds for the areas changed.
6. Do not commit `.env`, provider credentials, database credentials, generated vendor files, or local build artifacts.

## License

The PHP Composer manifest declares this project under the **MIT License**. No separate `LICENSE` file is currently committed.

## Repository

- GitHub: https://github.com/amrosslee/aggregator
- Maintainer/author: Amr Saleh
