# Flight Search API: Project Guidelines

A Laravel backend API that searches flights, returns ticket prices, and filters/sorts results. This is a clean-room rebuild, intended as a portfolio/reference project.

---

## 1. Goals and non-goals

**Goals**
- Search available flights (one-way / round-trip) across a pluggable supplier layer
- Return normalized offers with prices
- Filter and sort results server-side
- Showcase clean architecture, tests, and tooling

**Non-goals (for now)**
- Booking, payments, user accounts
- Using any paid service
- Scraping supplier sites (fragile and usually against their terms)

---

## 2. Data source reality check (verify before committing)

The free-provider landscape changed. Findings from a December 2026 search; re-verify each one yourself:

| Provider | Status reported | Implication |
|---|---|---|
| **Kiwi.com Tequila** | Self-serve signup closed in May 2024; invitation / B2B partner only. One affiliate page also states a minimum of 50,000 MAU. | **Not usable for a new individual project** unless you already hold a key. |
| **Amadeus Self-Service** | One source reports the free self-service portal was decommissioned on 17 July 2026. | Confirm on Amadeus's own site before relying on it. Treat as unavailable until verified. |
| **Duffel** | Not verified in this research. | Check whether a free test mode / sandbox exists and what data it returns. |
| **Travelpayouts / Aviasales Data API** | Not verified in this research. | Check terms: typically cached (not live) prices, affiliate account required. |

**Decision rule:** whichever supplier you choose, keep it behind an interface (section 3) so the project never depends on a single vendor. Always ship a **fake provider** with deterministic data so the repo runs, demos, and tests with zero API keys. If Tequila access is not possible, the fake provider plus one real free-tier adapter is a legitimate, honest portfolio story.

---

## 3. Architecture

```
HTTP Request
   -> Form Request (validation)
   -> Controller (thin)
   -> Action / Service (SearchFlights)
        -> FlightProviderInterface  (adapter per supplier)
        -> Normalizer -> DTOs (FlightOffer, Segment, Money)
        -> FilterPipeline -> Sorter
   -> API Resource (response shape)
```

Principles:
- **Provider adapter pattern**: `FlightProviderInterface::search(SearchCriteria): FlightOfferCollection`. One class per supplier, bound in a service provider, selected via config.
- **Normalized domain DTOs**: supplier-specific shapes never leak into the API. Use readonly classes / value objects (`FlightOffer`, `Segment`, `Airport`, `Money`).
- **Money is not a float**: store amounts as integer minor units plus currency code.
- **Thin controllers**: controllers translate HTTP to an Action and back. No business logic.
- **Form Requests** for validation, **API Resources** for output.
- **Dependency injection** everywhere; no `new` inside business logic, no facades inside the domain layer.

Suggested structure:

```
app/
  Domain/Flights/
    DTO/            # FlightOffer, Segment, Money, SearchCriteria
    Contracts/      # FlightProviderInterface
    Filters/        # one class per filter
    Actions/        # SearchFlightsAction
  Infrastructure/Providers/
    FakeProvider.php
    <RealSupplier>Provider.php
  Http/
    Controllers/Api/V1/
    Requests/
    Resources/
```

---

## 4. API contract (design before code)

- `GET /api/v1/flights/search`
  - Required: `origin`, `destination`, `date`, `adults`
  - Optional: `return_date`, `cabin`, `currency`
  - Filters: `max_price`, `min_price`, `stops`, `airlines[]`, `departure_time_from`, `departure_time_to`, `max_duration`
  - Sorting/paging: `sort` (`price`, `duration`, `departure`), `direction`, `page`, `per_page`
- `GET /api/v1/airports?q=` for autocomplete
- Optional async pattern if suppliers are slow: `POST /searches` returns an id, then `GET /searches/{id}`

Conventions:
- Versioned prefix (`/v1`)
- Consistent JSON error envelope (code, message, details) with correct HTTP status codes
- IATA codes validated (`^[A-Z]{3}$`), dates validated as ISO-8601 and not in the past
- Document with OpenAPI (Scribe or a hand-written spec)

---

## 5. Filter and sort pipeline

- Each filter is a small, single-purpose class implementing a common interface (`apply(Collection, FilterCriteria): Collection`).
- Filters run in sequence through a pipeline; adding a filter means adding a class, not editing a giant method.
- Each filter has its own unit test.
- Decide per filter whether it can be pushed down to the supplier query (cheaper) or must run locally (after fetch). Document which is which.

---

## 6. Caching and performance

- Cache **normalized search results** keyed by a hash of the canonical search criteria (not filters, so different filters reuse the same cached fetch).
- Short TTLs for prices (minutes, not hours); longer for static data (airports, airlines).
- Cache supplier auth tokens until just before expiry.
- Use Redis for cache; avoid N+1 queries on any DB-backed reference data.
- Protect against cache stampedes (atomic locks) on popular routes.

---

## 7. Resilience and security

- HTTP client timeouts, limited retries with backoff, and circuit-breaker-style fallback where reasonable.
- Map all supplier failures to clean API errors; never expose raw supplier responses or stack traces.
- Rate limiting per IP/key (`throttle` middleware).
- Secrets only via `.env` and config; never commit keys; ship `.env.example`.
- Keep populated local `.env` files for development and runtime use, but ensure `.env` remains ignored and untracked. `.env.example` must contain blank placeholders only; never commit populated credentials or secrets.
- Validate and sanitize all input; no raw SQL string concatenation.
- Log with context (request id, provider, latency) but never log secrets or personal data.

---

## 8. Testing

- **Unit tests**: filters, sorters, DTO/normalizer mapping, money handling.
- **Feature tests**: full endpoint tests using `Http::fake()` or the fake provider; cover validation errors, empty results, supplier timeout, and supplier error paths.
- Use Pest or PHPUnit; aim for meaningful coverage of the domain layer rather than a vanity percentage.
- Provide factories/builders for test offers.

---

## 9. Tooling and CI

- **Docker-first validation**: run Laravel, Composer, Pint, PHPStan/Larastan, tests, and endpoint checks through the repository's Docker Compose stack. Do not use host `php artisan`, `composer`, or other PHP tool commands for repository validation.
- Laravel 11/12/13, Laravel Sail or Docker Compose for one-command setup
- **Laravel Pint** (code style) and **Larastan/PHPStan** (static analysis, aim for a high level)
- GitHub Actions: install, Pint check, PHPStan, tests on every push/PR
- Conventional commits, small focused PRs/commits so the history reads well
- Dependabot or Renovate for dependency updates

---

## 10. Bad-practice audit of the existing source

Review the old weghat code against this checklist and record each finding in `docs/audit.md` with: *what it was, why it's a problem, how this rewrite fixes it.* That document becomes a strong portfolio asset.

**Structure**
- [ ] Fat controllers / business logic in routes or views
- [ ] God classes, long methods, deep nesting
- [ ] Supplier logic coupled directly to controllers
- [ ] Duplicated code across endpoints

**Data and money**
- [ ] Floats for prices, missing currency handling
- [ ] Unnormalized supplier arrays passed straight to the client
- [ ] Timezone mistakes in departure/arrival times

**Security**
- [ ] Hardcoded API keys or credentials in the repo or history
- [ ] Missing input validation, raw queries, mass assignment issues
- [ ] No rate limiting, permissive CORS, verbose error output in production

**Performance**
- [ ] No caching of repeat searches
- [ ] Sequential supplier calls that could be concurrent
- [ ] N+1 queries, unbounded result sets, no pagination

**Reliability and quality**
- [ ] No timeouts/retries; swallowed exceptions
- [ ] No tests, no CI, no static analysis
- [ ] Inconsistent response/error formats, no API versioning or docs

Note: confirm the old project's license/ownership allows you to reference it publicly. Describe the problems in your own words and do not copy its code into your repo.

---

## 11. Build order

1. Scaffold: Laravel, Sail/Docker, Pint, Larastan, CI skeleton, `.env.example`
2. Domain DTOs, `FlightProviderInterface`, **FakeProvider**
3. Search endpoint: Form Request, Action, API Resource, error format
4. Filter and sort pipeline with unit tests
5. Caching layer
6. First real provider adapter (after the section 2 verification)
7. Airports endpoint
8. Resilience, rate limiting, logging
9. OpenAPI docs, README with architecture diagram, `docs/audit.md`

---

## 12. Definition of done (portfolio-ready)

- [ ] `git clone` then one command to run, with no API keys needed (fake provider)
- [ ] CI green: Pint, PHPStan, tests
- [ ] README explains architecture, decisions, trade-offs, and how to add a new provider
- [ ] Interactive or static API docs
- [ ] Audit document showing what was improved and why
- [ ] No secrets in repo history

---

## Repository implementation notes

These notes capture current repository-specific caveats that should not obscure the public README:

- Docker is the preferred validation path. Run Laravel, Composer, Pint, PHPStan/Larastan, tests, and endpoint checks through Docker Compose.
- The repository currently has a root `README.md` for GitHub visibility. Keep one canonical README at repository root rather than duplicating it under `laravel-app/`.
- `laravel-app/.env` is a local runtime file and is intentionally ignored and untracked. A populated local `.env` is normal; `.env.example` must stay blank.
- `config/flights.php` currently enables `FakeProvider` and `AviasalesProvider`. The fake provider keeps local demos and tests keyless.
- The legacy `app/Services` classes remain in the repository for reference but are not the new domain/provider architecture.
- Docker uses MySQL; `database/database.sqlite` is available for local use but is not the Docker database.
- The PHP Docker image uses PHP 8.4 and pins Redis PHP extension 6.3.0 to avoid the incompatible Redis 6.4.0 `phpser` build.
- The GitHub Actions workflow performs CI only. Deployment/CD is not configured yet.
- The README should describe current behavior and avoid claiming features that are not implemented.
