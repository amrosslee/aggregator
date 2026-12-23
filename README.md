# Aggregator

![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-7-DC382D?logo=redis&logoColor=white)
![Pest](https://img.shields.io/badge/Pest-5-FF4088)
![GitHub Actions](https://img.shields.io/badge/CI-GitHub_Actions-2088FF?logo=githubactions&logoColor=white)

Aggregator is a portfolio flight-search API built with Laravel 13. It uses domain-driven design (DDD) to keep provider-specific data outside the domain, normalize flight offers, and make supplier adapters replaceable.

The project currently combines:

- A deterministic fake provider for keyless demos and tests.
- A Travelpayouts/Aviasales cached-price adapter using `v1/prices/cheap`.
- A normalized search flow with immutable domain DTOs.
- Docker-first development and validation.
- GitHub Actions CI for Composer validation, Pint, Larastan, and tests.

> The project is under active development. Filtering, caching, airports autocomplete, and OpenAPI documentation are planned but not yet complete.

## Architecture

The flight-search flow is:

```text
HTTP request
  -> Form Request validation
  -> Thin controller
  -> SearchAggregator
  -> Searchable provider adapter
  -> Normalized DTOs
  -> API Resource
```

The domain layer contains:

- `SearchCriteria`
- `FlightOffer`
- `FlightOfferCollection`
- `Segment`
- `Money`
- `Searchable` provider contract
- `SearchAggregator`

Provider-specific request and response mapping lives under `app/Infrastructure/Providers`. The domain does not depend on HTTP or Laravel facades.

## Technology

| Area | Technology |
| --- | --- |
| Language/runtime | PHP 8.4 |
| Framework | Laravel 13 |
| Architecture | Domain-driven design, immutable DTOs, provider adapter pattern |
| Dependency management | Composer 2, npm |
| API | Laravel JSON API resources, Form Requests, versioned routes |
| Authentication | Laravel Sanctum |
| Provider HTTP | Laravel HTTP client / Guzzle |
| Data provider | Travelpayouts/Aviasales Data API (`v1/prices/cheap`) |
| Deterministic data | Fake provider with no API key |
| Testing | Pest 5 |
| Static analysis | PHPStan with Larastan level 5 |
| Formatting | Laravel Pint |
| Containers | Docker and Docker Compose |
| Web server | nginx 1.27 with PHP-FPM |
| Database | MySQL 8 in Docker; SQLite available for local use |
| Cache/queue services | Redis 7 |
| Frontend assets | Vite 8, Tailwind CSS 4, Axios |
| CI | GitHub Actions |
| Deployment/CD | Not yet configured |

## Project Structure

```text
.
├── .github/workflows/ci.yml       # Docker-based GitHub Actions CI
├── docker-compose.yml             # app, nginx, MySQL, Redis, and Vite services
├── Dockerfile                     # development and production PHP-FPM stages
├── Makefile                       # common Docker commands
└── laravel-app/
    ├── app/
    │   ├── Domain/Flights/        # DTOs, contracts, exceptions, aggregator
    │   ├── Infrastructure/       # Fake and Aviasales provider adapters
    │   ├── Http/                  # controllers, requests, resources
    │   └── Providers/             # Laravel container bindings
    ├── config/flights.php         # enabled flight providers
    ├── docs/GUIDELINES.md         # architecture, build order, and project rules
    ├── routes/api.php             # API routes
    └── tests/                     # unit and feature tests
```

## Quick Start

Requirements:

- Docker Engine
- Docker Compose v2

From the repository root:

```bash
make setup
```

This:

1. Creates `laravel-app/.env` from `.env.example` when needed.
2. Builds the Docker application image.
3. Installs Composer dependencies.
4. Generates an application key when needed.
5. Starts the Docker stack.

The application is available at:

```text
http://localhost:8000
```

Useful commands:

```bash
make up
make down
make logs
make shell
make test
make fresh
```

## Environment and Credentials

The local `laravel-app/.env` file is expected for development and runtime configuration. It is ignored by Git and must remain untracked.

`.env.example` contains blank placeholders only. Never commit populated credentials.

The current Aviasales adapter uses:

```dotenv
TRAVELPAYOUTS_TOKEN=
```

The fake provider allows keyless local demos and tests. The Aviasales adapter is enabled in `config/flights.php`; when no token is configured, the aggregator keeps the fake-provider result and reports the real-provider failure internally.

## API

All API routes use the `/api` prefix.

### Flight search

```http
GET /api/v1/flights/search?origin=CAI&destination=DXB&date=2027-01-15&adults=1
```

Required parameters:

- `origin` — uppercase three-letter IATA code
- `destination` — uppercase three-letter IATA code
- `date` — ISO date in `Y-m-d` format, today or later
- `adults` — integer from 1 to 9

Optional parameters:

- `return_date`
- `cabin` — `economy`, `premium_economy`, `business`, or `first`
- `currency` — uppercase three-letter currency code

Successful responses use Laravel API Resources:

```json
{
  "data": [
    {
      "id": "fake-...",
      "provider": "fake",
      "price": {
        "amount": 30943,
        "currency": "USD"
      },
      "stops": 0,
      "duration_minutes": 180,
      "segments": [
        {
          "from": "CAI",
          "to": "DXB",
          "departs_at": "2027-01-15T06:30:00+00:00",
          "arrives_at": "2027-01-15T09:30:00+00:00",
          "carrier": "MS",
          "carrier_name": null,
          "flight_number": "MS100"
        }
      ]
    }
  ]
}
```

API errors use a consistent envelope:

```json
{
  "code": "validation_error",
  "message": "The submitted search criteria are invalid.",
  "details": {
    "origin": ["The origin field is required."]
  }
}
```

Current error codes include:

- `validation_error`
- `provider_error`
- `http_error`
- `internal_error`

### Authentication

The existing customer authentication routes are:

- `POST /api/login`
- `POST /api/register`

## Testing and Quality

Run checks through Docker:

```bash
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse --no-progress --memory-limit=1G
docker compose exec app composer validate --strict --no-check-publish
```

The GitHub Actions workflow runs the same checks in a clean Docker build.

## Production Image

Build the production PHP-FPM image from the repository root:

```bash
docker build --target prod -t aggregator-app:prod .
```

The production stage:

- Installs Composer dependencies without development packages.
- Copies the application into the image.
- Runs as `www-data`.
- Enables PHP OPcache.

Production deployment still requires an external nginx/reverse proxy, database, Redis, environment variables, migrations, TLS, and persistent storage.

## Documentation

- [Project guidelines and build order](laravel-app/docs/GUIDELINES.md)
- [Docker Compose configuration](docker-compose.yml)
- [GitHub Actions workflow](.github/workflows/ci.yml)

## Contributing

1. Create a focused branch.
2. Keep domain logic independent of Laravel and supplier-specific response shapes.
3. Add or update focused unit/feature tests.
4. Run Pint, Larastan, Composer validation, and tests through Docker.
5. Never commit `.env`, credentials, generated vendor files, or local build artifacts.

## License

The Composer manifest declares the project under the MIT License. A separate `LICENSE` file has not yet been added.
