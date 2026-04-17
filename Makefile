# Μόνο Docker — δεν χρειάζεται τοπικό PHP/Composer.
# Ο φάκελος του project είναι mount στο container: οι αλλαγές στα αρχεία
# φαίνονται αμέσως. Rebuild εικόνας μόνο όταν αλλάζει docker/php/Dockerfile.

.PHONY: help setup up down build rebuild install key shell fix-perms logs

COMPOSE := docker compose

help:
	@echo "Όλα μέσω Docker (δες και ./dc):"
	@echo "  make setup      — πρώτη φορά: .env, build, composer, key, up"
	@echo "  make up / down  — εκκίνηση / σταμάτημα"
	@echo "  make install    — composer install στο container"
	@echo "  make shell      — sh μέσα στο app"
	@echo "  make rebuild    — ξανά build εικόνας PHP + restart (μετά από αλλαγή Dockerfile)"
	@echo "  make fix-perms  — δικαιώματα storage/ (αν χρειάζεται)"

setup:
	@test -f .env || cp .env.example .env
	$(COMPOSE) build
	$(COMPOSE) run --rm app composer install --no-interaction
	$(COMPOSE) run --rm app php artisan key:generate --force
	$(COMPOSE) up -d
	@echo "Άνοιξε http://localhost:$${APP_PORT:-8080}"

up:
	$(COMPOSE) up -d

down:
	$(COMPOSE) down

build:
	$(COMPOSE) build

rebuild:
	$(COMPOSE) build --no-cache
	$(COMPOSE) up -d --force-recreate

install:
	$(COMPOSE) run --rm app composer install --no-interaction

key:
	$(COMPOSE) run --rm app php artisan key:generate --force

shell:
	$(COMPOSE) exec app sh

fix-perms:
	$(COMPOSE) exec -u root app chown -R www-data:www-data storage bootstrap/cache || true
	$(COMPOSE) exec -u root app chmod -R ug+rwx storage bootstrap/cache || true

logs:
	$(COMPOSE) logs -f
