# Env Doctor

**A tiny, read-only CLI that checks your Laravel `.env` for common production mistakes — before your users find them.**

[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](#)
[![Laravel](https://img.shields.io/badge/Laravel-.env-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](#)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

Built by [Sarfaraz Ahmad](https://github.com/sarfaraz-ahmad-sa) — Team Lead & Full-Stack Developer (PHP · Laravel · SQL Server).

---

## Why use it

`.env` mistakes are some of the most common — and most costly — production issues:

- `APP_DEBUG=true` left on in production leaks stack traces and environment values.
- A missing `APP_KEY` breaks encryption and sessions.
- `DB_PASSWORD=root` or an empty password ships from a local machine.
- `http://` URLs and insecure session cookies silently downgrade security.
- `LOG_LEVEL=debug` floods logs with sensitive request data.

**Env Doctor** scans a `.env` file locally, explains each risk and gives a concrete fix. It never sends data anywhere, never changes your file and has zero dependencies beyond PHP.

## Install

Requires **PHP 8.1+**.

```bash
git clone https://github.com/sarfaraz-ahmad-sa/env-doctor.git
cd env-doctor
composer install
```

Or copy `bin/env-doctor` and `src/` into your project and run `composer dump-autoload`.

## Usage

```bash
./bin/env-doctor .env
./bin/env-doctor /path/to/production.env
./bin/env-doctor .env --json
```

Example output:

```text
Env Doctor — .env
APP_ENV: production
------------------------------------------------------------
[ERROR] debug-in-production: APP_DEBUG=true while APP_ENV is production.
    -> Set APP_DEBUG=false. Debug mode exposes stack traces, environment values and credentials.
[WARNING] http-app-url: APP_URL uses http:// in production.
    -> Serve the application over HTTPS and set APP_URL to the https:// address.
[WARNING] insecure-session-cookie: SESSION_SECURE_COOKIE is not enabled in production.
    -> Set SESSION_SECURE_COOKIE=true so session cookies are only sent over HTTPS.
[ERROR] weak-db-password: DB_PASSWORD is a common weak default value.
    -> Replace it with a strong, unique password and rotate it.
------------------------------------------------------------
Summary: 2 error(s), 2 warning(s), 0 info.
```

Exit codes make it easy to use in CI or a pre-deploy hook:

| Exit code | Meaning |
| :-- | :-- |
| `0` | No errors (warnings/info may still be reported) |
| `1` | One or more errors found |
| `2` | File could not be read |

## Checks

| Check | Severity | When it triggers |
| :-- | :-- | :-- |
| `debug-in-production` | Error | `APP_DEBUG=true` while `APP_ENV` is production/live |
| `missing-app-key` | Error | `APP_KEY` is missing or empty |
| `weak-db-password` | Error | `DB_PASSWORD` is a common default (`root`, `password`, `123456`) |
| `empty-db-password` | Warning | Non-sqlite database connection with an empty password |
| `http-app-url` | Warning | `APP_URL` starts with `http://` in production |
| `insecure-session-cookie` | Warning | `SESSION_SECURE_COOKIE` is not `true` in production |
| `debug-log-level` | Warning | `LOG_LEVEL=debug` in production |
| `array-cache-in-production` | Warning | `CACHE_STORE`/`CACHE_DRIVER` is `array` in production |
| `sync-queue-in-production` | Info | `QUEUE_CONNECTION=sync` in production |
| `app-key-format` | Info | `APP_KEY` does not start with `base64:` |
| `missing-app-env` | Info | `APP_ENV` is not set |
| `parse-problem` | Warning | A `.env` line could not be parsed |

## Safe by design

- **Read-only** — the `.env` file is never modified.
- **Offline** — no network requests, no telemetry.
- **No secret printing** — output never echoes actual secret values.
- **Zero dependencies** — only PHP 8.1+ itself.
- **Conservative assumptions** — sqlite and testing connections do not require a database password.

## CI example

Fail a deployment when errors exist:

```yaml
- name: Check production env
  run: php bin/env-doctor .env.production
```

Or in a Laravel deploy script:

```bash
php bin/env-doctor .env || { echo "Fix env errors before deploying"; exit 1; }
```

## Development

```bash
composer install
php tests/run.php
```

The test suite uses plain PHP assertions and requires no external packages.

## Project structure

```text
bin/env-doctor        CLI entry point
src/EnvFile.php       Minimal .env parser
src/Doctor.php        Checks and exit code logic
src/Finding.php       Finding value object
tests/run.php         Dependency-free test runner
```

## Contributing

Ideas and pull requests are welcome. Keep checks conservative, avoid false positives and never print secret values. Add a test in `tests/run.php` for every new check.

## License

[MIT](LICENSE) © Sarfaraz Ahmad

## More from Sarfaraz

- [laravel-production-checklist](https://github.com/sarfaraz-ahmad-sa/laravel-production-checklist) — pre-release checklist and deploy guides for Laravel apps
- [sql-server-health-kit](https://github.com/sarfaraz-ahmad-sa/sql-server-health-kit) — read-only T-SQL scripts for daily SQL Server health checks
- [mysql-health-kit](https://github.com/sarfaraz-ahmad-sa/mysql-health-kit) — read-only SQL scripts for daily MySQL and MariaDB health checks
- [OpenReportOps](https://github.com/sarfaraz-ahmad-sa/OpenReportOps) — reporting analysis toolkit with an MCP server for AI assistants
- [Profile](https://github.com/sarfaraz-ahmad-sa) · [Portfolio](https://sarfaraz-ahmad-sa.github.io/SarfarazAhmad/)
