.PHONY: help setup db-init db-create db-reset build quality test dev stop restart run scenario

SHELL := /usr/bin/env bash
.DEFAULT_GOAL := help

# Load .env variables for Makefile recipes without exporting APP_ENV into phpunit
ifneq (,$(wildcard .env))
	include .env
endif

DB_HOST ?= 127.0.0.1
DB_PORT ?= 5432
DB_DATABASE ?= ecommerce_elektronik
DB_TEST_DATABASE ?= ecommerce_elektronik_test
DB_USERNAME ?= postgres
DB_PASSWORD ?= postgres

help: ## Tampilkan daftar perintah Makefile
	@echo ""
	@echo "Voltara Electronics - Makefile Commands"
	@echo "========================================"
	@awk 'BEGIN {FS = ":.*##"; printf ""} /^[a-zA-Z0-9_-]+:.*##/ { printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2 }' $(MAKEFILE_LIST)
	@echo ""

setup: ## Setup penuh sekali jalan (env, composer, npm, DB, migrate+seed, build)
	@test -f .env || cp .env.example .env
	composer install --no-interaction
	npm install
	@grep -q '^APP_KEY=base64:' .env || php artisan key:generate --no-interaction
	$(MAKE) db-create
	php artisan migrate --seed --no-interaction
	$(MAKE) build

db-init: ## Inisialisasi user/role & database PostgreSQL lokal via sudo -u postgres
	@echo "Menginisialisasi role '$(DB_USERNAME)' dan database di PostgreSQL lokal..."
	@sudo -u postgres psql -tAc "SELECT 1 FROM pg_roles WHERE rolname='$(DB_USERNAME)'" | grep -q 1 \
		&& sudo -u postgres psql -c "ALTER USER \"$(DB_USERNAME)\" WITH SUPERUSER PASSWORD '$(DB_PASSWORD)';" \
		|| sudo -u postgres psql -c "CREATE USER \"$(DB_USERNAME)\" WITH SUPERUSER PASSWORD '$(DB_PASSWORD)';"
	@sudo -u postgres psql -tAc "SELECT 1 FROM pg_database WHERE datname='$(DB_DATABASE)'" | grep -q 1 \
		|| sudo -u postgres createdb -O "$(DB_USERNAME)" "$(DB_DATABASE)"
	@sudo -u postgres psql -tAc "SELECT 1 FROM pg_database WHERE datname='$(DB_TEST_DATABASE)'" | grep -q 1 \
		|| sudo -u postgres createdb -O "$(DB_USERNAME)" "$(DB_TEST_DATABASE)"
	@echo "✅ Role dan database PostgreSQL siap digunakan."

db-create: ## Buat database PostgreSQL utama dan testing jika belum ada
	@echo "Memeriksa & membuat database PostgreSQL ($(DB_DATABASE), $(DB_TEST_DATABASE))..."
	@if ! PGPASSWORD="$(DB_PASSWORD)" psql -h "$(DB_HOST)" -p "$(DB_PORT)" -U "$(DB_USERNAME)" -d postgres -c '\q' 2>/dev/null; then \
		echo "⚠️  Koneksi TCP ke PostgreSQL untuk '$(DB_USERNAME)' belum siap. Menjalankan inisialisasi otomatis (sudo -u postgres)..."; \
		$(MAKE) db-init; \
	fi
	@PGPASSWORD="$(DB_PASSWORD)" psql -h "$(DB_HOST)" -p "$(DB_PORT)" -U "$(DB_USERNAME)" -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname = '$(DB_DATABASE)'" | grep -q 1 || \
		PGPASSWORD="$(DB_PASSWORD)" createdb -h "$(DB_HOST)" -p "$(DB_PORT)" -U "$(DB_USERNAME)" "$(DB_DATABASE)"
	@PGPASSWORD="$(DB_PASSWORD)" psql -h "$(DB_HOST)" -p "$(DB_PORT)" -U "$(DB_USERNAME)" -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname = '$(DB_TEST_DATABASE)'" | grep -q 1 || \
		PGPASSWORD="$(DB_PASSWORD)" createdb -h "$(DB_HOST)" -p "$(DB_PORT)" -U "$(DB_USERNAME)" "$(DB_TEST_DATABASE)"

db-reset: ## Reset ulang database & isi data seeder elektronik
	php artisan migrate:fresh --seed --no-interaction

quality: ## Jalankan Laravel Pint & TypeScript check (vue-tsc)
	vendor/bin/pint --format agent
	npx vue-tsc --noEmit

build: ## Type-check Vue/TS dan build asset produksi Vite
	npx vue-tsc --noEmit
	npm run build

test: ## Jalankan seluruh pengujian PHPUnit (Unit & Feature)
	php artisan test --compact

dev: ## Jalankan server Laravel & Vite secara paralel (composer run dev)
	composer run dev

stop: ## Matikan server Laravel, queue, pail, dan Vite lokal
	@echo "Mematikan server Laravel & Vite..."
	@-pkill -f "$(CURDIR)/artisan (serve|dev|queue:listen|pail)" 2>/dev/null || true
	@-pkill -f "php artisan (serve|dev|queue:listen|pail)" 2>/dev/null || true
	@-pkill -f "$(CURDIR)/node_modules/.bin/vite" 2>/dev/null || true
	@-fuser -k 8000/tcp 5173/tcp 2>/dev/null || true
	@echo "✅ Server lokal dihentikan."

restart: ## Matikan lalu nyalakan ulang server Laravel & Vite
	$(MAKE) stop
	$(MAKE) dev

run: ## Skenario sekali jalan: setup/migrate/build lalu jalankan server lokal
	@test -f .env || cp .env.example .env
	@test -d vendor || composer install --no-interaction
	@test -d node_modules || npm install
	$(MAKE) db-create
	php artisan migrate --seed --no-interaction
	$(MAKE) build
	@echo "Menjalankan Voltara Electronics di http://localhost:8000 ..."
	composer run dev

scenario: ## Skenario verifikasi E2E penuh: quality + build + reset DB + semua test
	@echo "==> [1/4] Menjalankan code quality (Pint & vue-tsc)..."
	$(MAKE) quality
	@echo "==> [2/4] Membangun asset frontend produksi..."
	npm run build
	@echo "==> [3/4] Menyiapkan database & seeder..."
	$(MAKE) db-create
	php artisan migrate:fresh --seed --no-interaction
	@echo "==> [4/4] Menjalankan seluruh skenario Feature & Unit Test..."
	php artisan test --compact
	@echo "✅ Seluruh skenario verifikasi berhasil!"
