# Patchbay

**A self-hosted HTTP workflow engine for receiving, transforming, filtering and forwarding API events, written in plain PHP.**

Patchbay gives each workflow its own webhook URL. Incoming requests are stored right away and queued. A background worker then runs the workflow's steps in order: filter the event, reshape the payload, wait, log, and send it on to other HTTP services. Everything is managed from a small web dashboard.

No framework, no Composer packages, no Node build step and no external queue. You need PHP 8.2 and SQLite (or MySQL).

---

## Features

- **Webhook endpoints per workflow.** Each workflow gets a `/hook/{token}` URL that accepts `POST`, `PUT` and `PATCH`. Tokens can be rotated from the dashboard.
- **Fast ingestion, async execution.** Requests are stored and queued at once; a worker processes them separately.
- **Five step types:** Filter, Transform, HTTP request, Delay and Log.
- **Templating** with `{{payload.*}}`, `{{headers.*}}`, `{{query.*}}`, `{{event.*}}`, `{{workflow.*}}` and `{{secret.*}}`.
- **Encrypted secrets vault** (AES-256-GCM) for credentials used inside workflows.
- **Retries** for HTTP steps, with per-step retry limits and delays, plus manual retry from the dashboard.
- **Full execution timeline.** Every step records its timing, status, input and output.
- **Optional HMAC-SHA256 signature checks** and allowed-origin restrictions for incoming webhooks.
- **Read-only JSON API** with bearer-token API keys.
- **Built-in protections:** SSRF guard, rate limiting, payload size cap, CSRF tokens, header redaction and an audit log.
- **SQLite by default**, MySQL supported.

---

## How it works

```
Sender ──► /hook/{token} ──► events (stored) ──► executions (queued)
                                                        │
                                                 cli/worker.php
                                                        │
                            Filter → Transform → Delay → HTTP request → Log
                                                        │
                                          execution_logs (step timeline)
```

1. A sender calls `/hook/{token}`.
2. Patchbay finds the active workflow. It applies rate limits, origin rules, the payload size limit and, if enabled, signature verification.
3. The raw event is saved, with sensitive headers redacted, and an execution is queued.
4. The worker claims the execution atomically and runs the steps in order. The current payload is saved between steps, so delays and retries resume where they stopped.

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) for more detail.

---

## Requirements

- PHP **8.2+**
- PDO with `pdo_sqlite` (default) or `pdo_mysql`
- OpenSSL extension
- cURL extension (recommended; PHP streams are used as a fallback)
- A writable `storage/` directory
- Either a long-running worker process or a cron job

---

## Quick start

```bash
git clone https://github.com/rahulvivaan167/Patchbay.git
cd Patchbay

cp .env.example .env          # then set APP_URL (and APP_KEY if you like)
php cli/doctor.php            # checks your environment
php cli/migrate.php           # creates the database schema

# Terminal 1: web app
php -S 127.0.0.1:8080 -t public public/router.php

# Terminal 2: worker
php cli/worker.php
```

Open **http://127.0.0.1:8080/setup** to create the owner account, then create your first workflow.

> If `APP_KEY` is left blank, Patchbay generates `storage/app.key` on first boot. **Back this key up.** Without it, encrypted secrets cannot be decrypted.

Full instructions are in [docs/INSTALLATION.md](docs/INSTALLATION.md).

---

## Workflow steps

| Step | What it does |
|---|---|
| **Filter** | Reads a value with dot notation (e.g. `repository.full_name`) and compares it. If the check fails, the execution is marked as skipped. Operators: `equals`, `strict_equals`, `not_equals`, `contains`, `not_contains`, `starts_with`, `ends_with`, `exists`, `not_exists`, `gt`, `gte`, `lt`, `lte`, `in`. |
| **Transform** | Reshapes the payload. Modes: `map`, `merge`, `pick`, `remove`. In map mode, a source starting with `=` is treated as a literal string. |
| **HTTP request** | Sends the current payload, or a custom body, to an HTTP/HTTPS URL. You can set the method, headers, timeout, retry limit and retry delay. |
| **Delay** | Pauses the execution for 1 second to 24 hours, then continues with the next step. |
| **Log** | Writes a templated message to the execution timeline. |

### Template values

You can use these in URLs, headers, custom bodies and log messages:

```
{{payload.user.email}}
{{headers.x-github-event}}
{{query.source}}
{{event.request_id}}
{{workflow.name}}
{{secret.DEPLOY_TOKEN}}
```

See [docs/WORKFLOWS.md](docs/WORKFLOWS.md) for details.

### Signed webhooks

If a workflow requires a signature, senders must include this header, computed over the exact raw request body:

```
X-Patchbay-Signature: sha256=<hex HMAC-SHA256 of the body using the workflow secret>
```

---

## JSON API

Create an API key in the dashboard and send it as a bearer token:

```bash
curl -H "Authorization: Bearer pb_..." http://127.0.0.1:8080/api/v1/executions?status=failed
```

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/workflows` | Workflow summary |
| `GET` | `/api/v1/events` | Latest captured events |
| `GET` | `/api/v1/executions` | Latest executions (supports `?status=`) |
| `GET` | `/api/v1/executions/{id}` | One execution with its step logs |
| `GET` | `/health` | Database health check (200 / 503), no auth needed |

The API is read-only on purpose. Changes go through the dashboard, which uses sessions and CSRF protection. See [docs/API.md](docs/API.md).

---

## Configuration

All settings live in `.env`. The main ones:

| Variable | Default | Purpose |
|---|---|---|
| `APP_URL` | `http://localhost:8080` | Public base URL |
| `APP_KEY` | *(auto)* | Encryption key; generated in `storage/app.key` if blank |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | Environment and debug mode |
| `SESSION_SECURE` | `false` | Set to `true` when served over HTTPS |
| `TRUST_PROXY` | `false` | Trust proxy headers for client IP |
| `DB_DRIVER` | `sqlite` | `sqlite` or `mysql` |
| `DB_DATABASE` | `storage/database/patchbay.sqlite` | SQLite file path |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | | MySQL connection |
| `RATE_LIMIT_WEBHOOKS` | `120` | Webhook rate limit per workflow and IP |
| `RATE_LIMIT_API` | `240` | API rate limit |
| `MAX_PAYLOAD_BYTES` | `1048576` | Maximum incoming body size (1 MiB) |
| `HTTP_TIMEOUT` | `15` | Default timeout for outgoing requests (seconds) |
| `RETENTION_DAYS` | `30` | How long events are kept |
| `WORKER_SLEEP` | `3` | Worker idle polling interval (seconds) |

---

## CLI commands

| Command | Description |
|---|---|
| `php cli/doctor.php` | Checks PHP version, extensions, storage permissions, key and database |
| `php cli/migrate.php` | Creates or updates the database schema |
| `php cli/worker.php` | Runs the worker continuously |
| `php cli/worker.php --once` | Processes the queue once and exits (for cron) |
| `php cli/worker.php --limit=50` | Sets the batch size per run (1–100, default 20) |
| `php cli/prune.php` | Deletes events older than the retention period, along with their executions and logs |

---

## Deployment

- Point your web server's document root at **`public/`**, never at the repository root.
- Run the worker under a supervisor. A systemd unit is included. If you can't run a daemon, call `worker.php --once` from cron every minute.
- Run `prune.php` daily.
- Back up the database **and** the encryption key together.

Example configs are in [`deploy/`](deploy/): Nginx, Apache, systemd, cron, logrotate and `php.ini`. See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) and [docs/OPERATIONS.md](docs/OPERATIONS.md).

---

## Security

- Passwords are hashed with `password_hash()`. API keys are stored only as SHA-256 hashes.
- Secrets and workflow signing keys are encrypted with AES-256-GCM.
- `Authorization`, `Cookie` and `X-API-Key` headers are redacted before events are stored.
- Outgoing requests to loopback, private and reserved IP addresses are blocked to reduce SSRF risk.
- Login, webhooks and the API are rate-limited.

Patchbay is not a substitute for a firewall. For sensitive setups, restrict the admin UI with a reverse proxy or VPN. See [docs/SECURITY.md](docs/SECURITY.md).

Outgoing HTTP delivery is **at-least-once**. If duplicate deliveries would cause problems, pass `{{event.request_id}}` to the destination as an idempotency key.

---

## Running tests

```bash
php tests/run.php               # unit tests
php tests/run-integration.php   # integration tests (uses a temporary SQLite DB)
```

---

## Project structure

```
cli/        Command-line tools (worker, migrate, doctor, prune)
config/     App, database and security configuration
database/   SQLite and MySQL schemas
deploy/     Example web server, systemd, cron and logrotate configs
docs/       Detailed documentation
public/     Web root: front controller and static assets
src/        Application code (controllers, services, repositories, security)
storage/    Database, cache and logs (not committed)
tests/      Unit and integration tests
views/      PHP templates for the dashboard
```

---

## License

No license file has been added yet. Add a `LICENSE` file to state how others may use this project.
