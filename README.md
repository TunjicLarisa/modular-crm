# Modular CRM

Laravel 12 / PHP 8.4 / MySQL 8.4 REST API with an extensible CRM core, a configurable Tickets module and asynchronous fiscalization. Authentication uses Laravel Sanctum.

## 1. Run with Docker

### macOS

Install Git and [Docker Desktop](https://docs.docker.com/desktop/setup/install/mac-install/), start Docker, and open a terminal in the cloned repository.

### Windows

Install [WSL 2](https://learn.microsoft.com/windows/wsl/install) with Ubuntu and [Docker Desktop](https://docs.docker.com/desktop/setup/install/windows-install/). Enable Ubuntu under Docker Desktop's WSL integration settings. Clone the repository inside the Ubuntu filesystem and run the following commands in the WSL terminal, not PowerShell.

### Installation

```bash
cp .env.example .env

docker run --rm -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" -w /var/www/html \
  laravelsail/php84-composer:latest \
  composer install --ignore-platform-reqs

./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
```

The provided `.env.example` uses the Docker database host `mysql`, internal port `3306`, host port `3307` and application port `8080`. 

### Running

Start the containers with `./vendor/bin/sail up -d`. In a separate terminal, start the fiscalization worker:

```bash
./vendor/bin/sail artisan queue:work database
```

API: `http://localhost:8080/api`. Stop the worker with `Ctrl+C` and the containers with `./vendor/bin/sail down`.

## 2. Run without Docker

### macOS

Install PHP 8.4 and Composer 2 using [Laravel Herd](https://herd.laravel.com/) or Homebrew, and install and start MySQL 8.4. In the cloned repository, run:

```bash
cp .env.example .env
```

### Windows

Install PHP 8.4 and Composer 2 using [Laravel Herd for Windows](https://herd.laravel.com/windows), and install and start MySQL 8.4. Ensure PHP, Composer and the `pdo_mysql` extension are available. In PowerShell, run:

```powershell
Copy-Item .env.example .env
```

### Installation 

Create a local MySQL database named `modular_crm` and a separate `testing` database. Configure `.env` with your local MySQL credentials.

The database user must exist and have access to both databases. Keep `DB_QUEUE_CONNECTION` unset or set to `mysql`.

```bash
composer install
php artisan key:generate
php artisan migrate --seed
```

### Running

Open two terminals in the project directory:

```bash
# Terminal 1: API
php artisan serve --host=127.0.0.1 --port=8080

# Terminal 2: fiscalization worker
php artisan queue:work database
```

API: `http://localhost:8080/api`.


## 3. Automated tests

```bash
# Docker
./vendor/bin/sail artisan test

# Native
php artisan test
```

Use a dedicated MySQL `testing` database; verify `phpunit.xml` before running tests because migrations reset the test schema. The full suite passed **31 tests** on macOS with Sail, including concurrent purchases, duplicate fiscalization, timeout recovery and retry exhaustion.

## 4. Open questions

- **Disabled module:** Existing orders and tickets are retained, but ticket routes and profile contributions are hidden. Previously queued fiscalization jobs can finish. Set `MODULE_TICKETS_ENABLED=false` in `.env`, clear caches (`php artisan optimize:clear`, prefixed with `./vendor/bin/sail` in Docker), and restart workers. Re-enabling restores access.
- **Cancellation during fiscalization:** If an order is cancelled while fiscalization is still in progress, the system should wait for the result. If fiscalization was successful, a fiscal correction should be made. The original order and payment history should always be preserved.
- **Permanent failure:** If fiscalization fails after all automatic retry attempts, the order remains paid and its fiscalization status is set to `failed`. In a production system, failed orders should be highlighted in red, with an option for an administrator to manually retry fiscalization within the legally required time frame. The same idempotency key should be used to prevent duplicate fiscalization.
- **Temporary ticket reservation:** Since payment is simulated, tickets are purchased immediately. With real payment processing, tickets should be temporarily reserved for a limited time (e.g. 15 minutes). If payment is not completed within that time, the tickets should become available to other customers again.
- **Event cancellation:** If an event is cancelled, customers should be notified, tickets invalidated, and payments refunded with the appropriate fiscal corrections. Refunded orders should no longer appear in the customer's active tickets section, but all order and payment records should remain in the database and be accessible to administrators.