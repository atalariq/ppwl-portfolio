# PPWL Portfolio

A personal portfolio and project manager built for the Advanced Web Programming
practicum (PPWL). It has a public site, an admin panel, a read-only REST API, and
a queue for contact notifications.

The application grows one meeting at a time. Source for meeting `x` lives on
branch `pertemuan<x>`.

## What is in it

- Public pages for home, about, experience, education, and projects, with search,
  category filters, technology filters, and four sort modes.
- Admin panel for projects, categories, technologies, skills, gallery images,
  profile, and incoming contact messages.
- Read-only JSON API under `/api`, rate limited to 60 requests per minute per IP.
- Contact form throttled at 3 messages per minute per IP, with a queued
  notification job.

## Video walkthrough

A recorded walkthrough for the final exam covers the public pages, the admin
panel, the JSON API, the queue, and a code walkthrough:
<https://youtu.be/3dbJM5FoS9Q>.

## Requirements

| Tool | Why |
|---|---|
| [mise](https://mise.jdx.dev/) | Pins Node, downloads PHP, runs every task |
| `curl` | Used by the PHP download script |
| Docker or Podman with Compose | Runs MariaDB locally and the production stack |

You do not need a system PHP, Composer, or a C toolchain. `mise run setup`
downloads a static PHP 8.5 build and Composer into `.php/` and checks both against
a pinned sha256.

## Quick start

```sh
git clone https://github.com/atalariq/ppwl-portfolio.git
cd ppwl-portfolio
mise install
mise run setup
mise run dev
```

Open <http://127.0.0.1:8000>. The admin panel is at <http://127.0.0.1:8000/admin>.

`mise run setup` installs PHP, Composer and npm dependencies, starts MariaDB,
generates `APP_KEY`, runs migrations and seeders, links storage, and builds
assets. The first run downloads PHP, Composer, npm packages, and web fonts, so
expect a few minutes. Later runs reuse all of it.

`mise run dev` keeps Laravel on port 8000 and Vite on port 5173 running until you
stop it.

Use `127.0.0.1`, not `localhost`. Cookies, asset URLs, and redirects assume one
host.

Seeded accounts:

| Login | Password | Role |
|---|---|---|
| `admin@example.com` or `admin` | `password123` | admin |
| `test@example.com` or `test` | `password` | regular user |

Change these before exposing the application to anyone else.

## Commands

| Command | What it does |
|---|---|
| `mise run setup` | First-time setup: PHP, dependencies, database, assets |
| `mise run dev` | MariaDB, Laravel on port 8000, and Vite |
| `mise run test` | Environment check, then the PHPUnit suite |
| `mise run doctor` | Check PHP version, extensions, GD and JPEG support |
| `mise run php:install` | Download the pinned static PHP and Composer |
| `mise run build` | Build production assets |
| `mise run fresh` | Drop the database, migrate, and seed |
| `mise run lint` | Check code style with Pint |
| `mise run check` | Pint, tests, and asset build |
| `mise run db:up` / `mise run db:down` | Start or stop the local MariaDB container |

Run PHP directly with `mise x -- php artisan ...`, or activate mise in your shell
with `mise activate`.

## PHP, GD, and the test suite

`mise` does not compile PHP. `scripts/install-php.sh` downloads a
[static-php-cli](https://static-php.dev/en/) build, PHP 8.5.8 with the `bulk`
extension set, and Composer 2.11.3. Both are pinned by version and sha256 and
unpacked into `.php/`, which git ignores.

`.mise.toml` puts `.php/bin` on `PATH` through `[env] _.path`. The `php` and
`composer` commands, `mise run` tasks, and `vendor/bin/*` scripts all use the same
interpreter. The `bulk` bundle carries `gd` with JPEG, PNG and FreeType, `intl`,
`zip`, `pdo_mysql`, and `pdo_sqlite`, which matches the extension set the
production image builds.

Five tests create fake images with `UploadedFile::fake()->image('*.jpg')`. That
helper calls GD in memory and writes the result to a temporary file. It reads no
file from disk, and the application never calls GD itself: uploads are moved, not
resized, and the `dimensions` rule uses core `getimagesize()`.

If GD lacks the JPEG codec, Laravel throws
`imagejpeg function is not defined and image cannot be generated` from
`Illuminate\Http\Testing\FileFactory`. To catch that before PHPUnit starts,
`scripts/doctor.php` checks the PHP version, the required extensions, the PDO
drivers, and `function_exists('imagejpeg')`. Both `tests/bootstrap.php` and the
`composer test` script run it.

```
$ mise run doctor
PHP             8.5.8 (cli)
gd              ok
intl            ok
zip             ok
pdo:mysql       ok
pdo:sqlite      ok
gd: JPEG        ok
gd: imagejpeg   ok
Semua pemeriksaan lulus.
```

If the check fails, reinstall the build:

```sh
rm -rf .php && mise run php:install
```

## Tests

```sh
mise run test
```

The suite runs on in-memory SQLite, configured in `phpunit.xml`. Local development
uses MariaDB. Tests never touch the development database.

## Production stack

The production image runs PHP-FPM, nginx, and supervisor in one container, with
MariaDB and a queue worker beside it.

```sh
cp .env.prod.example .env.prod
# set APP_KEY, DB_PASSWORD, DB_ROOT_PASSWORD, APP_URL
docker compose -p ppwl-prod -f compose.prod.yaml up -d --build
docker compose -p ppwl-prod -f compose.prod.yaml run --rm app php artisan migrate --seed --force
```

The application is at <http://127.0.0.1:8080>. Three services run: `app`, `queue`,
and `db`. Uploads live in the `app-storage` volume, database files in `db-data`.

`SESSION_SECURE_COOKIE=true` is correct for HTTPS. Turn it off only when you test
login over plain HTTP on your own machine.

Redeploy after a code change:

```sh
docker compose -p ppwl-prod -f compose.prod.yaml up -d --build
docker compose -p ppwl-prod -f compose.prod.yaml exec -T app php artisan migrate --force
```

Never run `docker compose down -v` on a stack you want to keep. It deletes both
volumes.

An optional Cloudflare Quick Tunnel is available through the `tunnel` profile.
Quick Tunnels are public and temporary, so use them for a demo, never for real
data.

## Troubleshooting

**`imagejpeg function is not defined and image cannot be generated`**
PHP loaded GD without the JPEG codec. Run `mise run doctor`, then
`rm -rf .php && mise run php:install`. Adding image files to the repository does
not help, because the tests generate their images in memory.

**`db` container unhealthy**
`DB_ROOT_PASSWORD` is empty, or `DB_USERNAME` is set to `root`. Fill in
`.env.prod` as shown in `.env.prod.example`. MariaDB reads these values only on
the first start with an empty volume.

**`SQLSTATE[HY000] [2002] Connection refused`**
Inside a container, `DB_HOST=127.0.0.1` points at the container itself. Set
`DB_HOST=db`.

**`SQLSTATE[HY000] [1045] Access denied`**
The database password changed after the volume was created. Restore the original
password, or remove the volume and start over.

**`Bind for 0.0.0.0:8080 failed: port is already allocated`**
Another container holds the port. Check with
`docker ps --format '{{.Names}} {{.Ports}}'`, then stop it or change the port
mapping in `compose.prod.yaml`.

**Jobs pile up in the `jobs` table**
The `queue` container is down or restarting. Check
`docker compose -p ppwl-prod -f compose.prod.yaml ps queue` and read its logs.
`QUEUE_CONNECTION` must be `database`.

**`npm run build` fails with `fetch failed` in `laravel:fonts`**
The asset build downloads web fonts from bunny.net. On a slow or filtered
network the request times out. Retry `mise run build`, or allow outbound HTTPS to
`fonts.bunny.net`.

## Repository layout

| Path | Contents |
|---|---|
| `app/` | Controllers, models, jobs, form requests |
| `routes/` | `web.php`, `auth.php`, `api.php`, `console.php` |
| `resources/` | Blade views, CSS, JavaScript |
| `database/` | Migrations, seeders, factories |
| `tests/` | Feature and unit tests, `bootstrap.php` |
| `scripts/` | `install-php.sh`, `doctor.php` |
| `docker/` | nginx, supervisor, php.ini, entrypoint |
| `.devcontainer/` | VS Code dev container and its Compose file |

## Branches and remotes

`origin` is GitHub, `gitlab` is the mirror used by the practicum deployment flow.
Push both:

```sh
git push origin pertemuan14
git push gitlab pertemuan14
```

## CI

`.gitlab-ci.yml` runs two jobs on a shared runner.

- `test` installs the same PHP extensions as the `Dockerfile`, then runs
  `scripts/doctor.php`, `pint --test`, and `php artisan test`.
- `compose:validate` copies `.env.prod.example` to `.env.prod` and runs
  `docker compose -f compose.prod.yaml config --quiet`.

There is no deploy job. You start the production stack yourself, as shown above.

## Environment files

| File | Purpose |
|---|---|
| `.env.example` | Template for local development |
| `.env.prod.example` | Template for the production stack |
| `.env` | Local values, never committed |
| `.env.prod` | Production values, never committed |

There is no `.env.local` cascade and no second database port. Local development
reads `.env`. The production stack reads `.env.prod`.

## For coding agents

Agent instructions live in `AGENTS.md`, generated by
[Laravel Boost](https://laravel.com/docs/boost). `boost.json`, `.mcp.json`, and
the skill tree in `.agents/` belong to that setup. Per-agent copies of the same
skills are gitignored.
