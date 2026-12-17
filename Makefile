.PHONY: setup up down logs shell test fresh

# First-time setup: .env, build, dependencies, app key, start everything
setup:
	test -f laravel-app/.env || cp laravel-app/.env.example laravel-app/.env
	docker compose build
	docker compose run --rm --no-deps app composer install
	grep -q '^APP_KEY=base64' laravel-app/.env || docker compose run --rm --no-deps app php artisan key:generate
	docker compose up -d

up:
	docker compose up -d --build

down:
	docker compose down

logs:
	docker compose logs -f app web node

shell:
	docker compose exec app bash

node-shell:
	docker compose exec node sh

test:
	docker compose exec app php artisan test

# Wipes the database volume and starts clean (migrations run automatically)
fresh:
	docker compose down -v
	docker compose up -d --build