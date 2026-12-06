# Repository Guidelines

## Project Overview

ЧКУ — «Читальный клуб умничек», private reading club platform with turn-based book selection, book verification, meetings, reading progress, ratings, reviews, and a club archive.

Business rules are source-of-truth documentation and live in `docs/business-rules.md`. Before changing domain behavior, API contracts, UI flows, seed data, or tests for club logic, read that file and keep the implementation aligned with it.

Core rule: the next book can be approved only when no active club member has read it before.

## Project Structure & Module Organization

This repository is a monorepo:

- `apps/chku-frontend` — Vue 3 frontend. Application code is in `src/`, assets are in `src/assets/` and `public/`, tests live near code as `src/**/__tests__/*.spec.ts`.
- `apps/chku-backend` — Laravel backend. Domain models are in `app/Models/`, enums in `app/Enums/`, API resources in `app/Http/Resources/`, controllers in `app/Http/Controllers/`, services in `app/Services/`, migrations and seeders in `database/`, and tests in `tests/`.
- `infra/docker` — development and production Docker Compose setup.
- `infra/deploy` and `infra/scripts` — deployment and database helper scripts.
- `docs` — product and business documentation.

Frontend dashboard UI is in `apps/chku-frontend/src/components/dashboard/`, page views are in `src/views/`, Pinia stores are in `src/stores/`, router setup is in `src/router/`, shared types are in `src/types/`, and local seed/domain data is in `src/data/`.

## Docker-Only Development

Run, test, install dependencies, and execute project scripts from Docker containers by default. Do not run `bun`, `composer`, `php artisan`, `npm`, or Vite directly on the host unless the user explicitly asks for host execution.

Use repository-level Makefile and Docker Compose flow from the repo root:

- `make dev-build` builds development images.
- `make dev` starts the development stack.
- `make dev-logs` tails development logs.
- `make dev-down` stops the development stack.
- `make backend-install` runs Composer install in the backend container.
- `make backend-key` generates the Laravel app key in the backend container.
- `make backend-migrate` runs Laravel migrations in the backend container.
- `make backend-test` runs backend tests in the backend container.

The development app is served through nginx on `http://localhost:8090`.

For commands not covered by Makefile targets, use the dev Compose file explicitly:

- `docker compose --env-file apps/chku-backend/.env -f infra/docker/dev/docker-compose.yml exec frontend bun run test:unit`
- `docker compose --env-file apps/chku-backend/.env -f infra/docker/dev/docker-compose.yml exec frontend bun run build`
- `docker compose --env-file apps/chku-backend/.env -f infra/docker/dev/docker-compose.yml exec frontend bun run lint`
- `docker compose --env-file apps/chku-backend/.env -f infra/docker/dev/docker-compose.yml exec frontend bun run format`
- `docker compose --env-file apps/chku-backend/.env -f infra/docker/dev/docker-compose.yml exec backend php artisan test`
- `docker compose --env-file apps/chku-backend/.env -f infra/docker/dev/docker-compose.yml exec backend php artisan migrate`
- `docker compose --env-file apps/chku-backend/.env -f infra/docker/dev/docker-compose.yml exec backend composer install`

If containers are not running, start them with `make dev` before using `exec`, or use the matching `docker compose ... run --rm <service> <command>` form for one-off commands.

## Build, Test, and Verification

Frontend scripts are defined in `apps/chku-frontend/package.json`:

- `bun run build` type-checks and creates a production build.
- `bun run test:unit` runs Vitest unit tests in `jsdom`.
- `bun run lint` runs Oxlint and ESLint with autofix.
- `bun run format` formats `src/` with Prettier.

Backend scripts are defined in `apps/chku-backend/composer.json` and Laravel Artisan:

- `php artisan test` runs PHPUnit/Laravel tests.
- `php artisan migrate` applies database migrations.
- `composer install` installs backend dependencies.

Execute these scripts inside the appropriate Docker service, not on the host.

## Business Rules & Domain Expectations

Follow `docs/business-rules.md` for product behavior. The MVP centers on this flow:

1. A member sees it is their turn to choose a book.
2. They propose a candidate book.
3. Active members respond whether they have read it.
4. If every active member answers `not_read`, the book can be approved.
5. The club reads the book, tracks progress, holds a meeting, rates and reviews it.
6. The finished book moves into the archive and rating list.

Important domain constraints:

- Book selection is turn-based, not vote-based.
- A candidate cannot be approved if any active member answered `read`.
- A candidate should not be auto-approved while any active member is `pending`.
- Only active members participate in the turn order and candidate verification.
- Historical selections, ratings, and reviews should remain when a member leaves the club.
- Ratings are one per member per book within a reading cycle and range from 1 to 10.

## Coding Style & Naming Conventions

Frontend:

- Use Vue 3 single-file components with `<script setup lang="ts">`.
- Templates use Pug via `<template lang="pug">`.
- Component names are PascalCase, for example `DashboardMeetingCard.vue`.
- TypeScript variables, functions, and data files use camelCase.
- Use icons from the connected `@lucide/vue` library instead of custom inline SVG icons when a suitable icon exists.
- Use scoped styles, BEM-like classes such as `current-book__details`, and shared tokens from `src/assets/base.css`.

Backend:

- Follow Laravel conventions for controllers, models, resources, migrations, factories, seeders, and tests.
- Keep domain state names aligned with existing enums in `apps/chku-backend/app/Enums/`.
- Prefer API resources for response shape changes instead of ad hoc controller arrays when a resource already exists.

Let configured formatters and linters decide formatting. Do not hand-format large unrelated areas.

## Testing Guidelines

Frontend tests use Vitest with `jsdom`. Name tests `*.spec.ts` and place them in the nearest `__tests__` directory, for example `src/views/__tests__/HomeView.spec.ts`. For UI changes, prefer Vue Test Utils assertions for rendered text, component state, and user-visible behavior.

Backend tests use Laravel/PHPUnit under `apps/chku-backend/tests`. Cover domain rules in feature or unit tests when changing candidate approval, turn order, reading cycles, meetings, ratings, reviews, or archive behavior.

Run relevant checks in Docker before submitting behavior changes. For full frontend verification, run `bun run test:unit` and `bun run build` inside the frontend container. For backend behavior, run `php artisan test` inside the backend container.

## UI/UX Direction

The interface should be modern, minimal, calm, stylish, readable, and low-noise. It should not feel like a corporate CRM, book marketplace, social network, heavy admin panel, children’s book site, or vintage parchment-themed site.

The dashboard should quickly answer:

- what the club is reading now;
- what my reading progress is;
- when the next meeting is;
- who chooses the next book;
- whether the candidate passed the “nobody has read it” check.

## Frontend Design Patterns

The frontend now uses a dark-first, calm, premium product interface. Keep future iterations aligned with this system instead of returning to a terminal-like or sharp-edged prototype style.

- Build Vue 3 SFCs with `<script setup lang="ts">`, Pug templates, scoped styles, and BEM-like classes.
- Use IBM Plex Sans as the main UI font through `--font-sans`; reserve `--font-mono` for cycle numbers, badges, compact labels, percentages, counters, and other short technical text.
- Use shared tokens from `src/assets/base.css`: `--bg-*`, `--text-*`, `--border*`, `--space-*`, `--accent`, `--warn`, `--danger`, `--radius-*`, and shadows. Avoid hard-coded colors except for intentional book-cover colors.
- Reuse global primitives from `src/assets/main.css`: `.container`, `.section-header`, `.label-text`, `.body-text`, `.button`, `.panel`, `.badge`, `.avatar`, `.progress`, `.data-list`, `.book-cover`, `.field-control`, `.inline-alert`, and `.status-dot`.
- Panels and cards should use dark graphite surfaces, subtle borders, `--radius-panel` / `--radius-inner`, and restrained shadows. Avoid nested decorative cards; use one clear surface per section.
- Keep layouts quiet and information-first: CSS grid/flex, generous but controlled spacing, consistent vertical rhythm, and strong hierarchy for current book, meetings, progress, archive entries, and forms.
- Header active indicators belong only to the main header navigation links. Do not show the green active dot inside dropdown menus.
- Banners should share the same structure: icon on the left, copy in the middle, actions on the right; stack actions on mobile.
- Archive cards should keep the footer simple and centered around the rating. Do not place proposer/member metadata in the card footer if it creates crowding.
- Forms should use `.field-control`, visible focus states, inline validation/errors, and mobile-safe action stacks. Avoid `window.alert()` for UI feedback.
- Use `@lucide/vue` icons for recognizable actions and metrics when helpful. Keep icons aligned with text, and ensure compact cards do not overflow at desktop, tablet, or mobile widths.
- Responsive behavior should collapse two-column grids to one column around `960px`; stack form actions and banner actions vertically around `640-760px`.

## Commit & Pull Request Guidelines

Git history uses short imperative commit subjects, for example `Add reusable dashboard components` and `Cover dashboard rendering tests`. Keep commits focused on one logical change.

Pull requests should include a concise summary, verification commands, linked issues when applicable, and screenshots or short recordings for visible UI changes. Call out skipped checks or follow-up work explicitly.

## Deployment & CI/CD

Deployment is automated via GitHub Actions. The workflow lives in `.github/workflows/ci.yml`.

### CI Pipeline

- **Pull Request to `main`**: runs frontend build (type-check + Vite) and backend tests (PHPUnit via Docker Compose).
- **Push to `main`**: after checks pass, deploys to production via SSH using `appleboy/ssh-action@v1`, executing `make deploy` on the server.

### Deploy Script

`infra/deploy/deploy.sh` (called via `make deploy`) performs the full deployment cycle:

1. `git fetch --all --prune` and `git reset --hard origin/main`
2. `make prod` — rebuilds and restarts production containers
3. `php artisan migrate --force` — applies database migrations
4. `php artisan optimize` — caches config, routes, views, events
5. `php artisan queue:restart` — restarts queue workers

### Production Environment

- GitHub Environment `production` with required secrets: `PROD_HOST`, `PROD_USER`, `PROD_SSH_KEY`, `PROD_PORT`
- Server: VPS with Docker, git, make installed
- Repo cloned at `/var/www/chku`
- `.env` configured manually on first setup (never committed)
- Error tracking: `SENTRY_LARAVEL_DSN` and `SENTRY_ENVIRONMENT=production` in `.env` send reported exceptions to the owner's Rustrak over Tailscale (`config/sentry.php`: no request bodies, SQL bindings or default PII); `make prod` sets `SENTRY_RELEASE` to the deployed commit
- Caddy reverse proxy on host, proxying to container nginx on `127.0.0.1:8080`
- Caddy config versioned in `infra/caddy/Caddyfile` (security headers, zstd/gzip, www→non-www redirect, access logs)
- Container nginx is bound to `127.0.0.1:8080:80` in prod compose — NOT exposed to the internet

### First-Time Server Setup

1. Clone repo: `git clone <repo-url> /var/www/chku`
2. Configure `.env`: `cp apps/chku-backend/.env.example apps/chku-backend/.env` and edit with production values
3. Set up Caddy:
   ```bash
   # Ubuntu 24.04 ships Caddy 2.6.2, which has known CVEs.
   # Install Caddy 2.11.9+ from https://caddyserver.com/docs/install#debian-ubuntu-raspbian
   # Edit infra/caddy/Caddyfile — replace YOUR_DOMAIN with the real domain
   sudo mkdir -p /var/log/caddy
   sudo cp infra/caddy/Caddyfile /etc/caddy/Caddyfile
   sudo caddy validate --config /etc/caddy/Caddyfile
   sudo systemctl reload caddy
   ```
4. Start the stack: `make prod`
5. Run first migration: use `docker compose exec` with prod compose file
6. Restrict the `deploy` user. It needs the `docker` group for `make deploy`, but not `sudo` (`sudo gpasswd -d deploy sudo`). Pin the CI key in `/home/deploy/.ssh/authorized_keys` to the deploy command, so a leaked `PROD_SSH_KEY` cannot open a shell:
   ```
   restrict,command="cd /var/www/chku && make deploy" ssh-ed25519 AAAA... chku-ci-deploy
   ```
   The forced command replaces the `script` sent by `appleboy/ssh-action`. Use a separate, unrestricted key for manual access.

### Database Backups

`infra/scripts/backup-db.sh` dumps the production database via `pg_dump` inside the db container.
Run manually or via cron on the server:

```
0 3 * * * cd /var/www/chku && make backup-db
```

## Security & Configuration Tips

Do not commit secrets, local environment files, database dumps, or production credentials. Keep deployment and database work routed through the existing `infra/` scripts and Makefile targets.

<!-- CODEGRAPH_START -->
## CodeGraph

This project has a CodeGraph MCP server (`codegraph_*` tools) configured. CodeGraph is a tree-sitter-parsed knowledge graph of every symbol, edge, and file. Reads are sub-millisecond and return structural information grep cannot.

### When to prefer codegraph over native search

Use codegraph for **structural** questions — what calls what, what would break, where is X defined, what is X's signature. Use native grep/read only for **literal text** queries (string contents, comments, log messages) or after you already have a specific file open.

| Question | Tool |
|---|---|
| "How does X work? / trace X / explain a system / architecture" | `codegraph_explore` (seed with symbol names) |
| "Where is X defined?" / "Find symbol named X" | `codegraph_search` |
| "What calls function Y?" | `codegraph_callers` |
| "What does Y call?" | `codegraph_callees` |
| "What would break if I changed Z?" | `codegraph_impact` |
| "Show me Y's signature / source / docstring" | `codegraph_node` |
| "Give me focused context for a task/area" | `codegraph_context` |
| "What files exist under path/" | `codegraph_files` |
| "Is the index healthy?" | `codegraph_status` |

### Rules of thumb

- **`codegraph_explore` is the workhorse for understanding questions** ("how does X work", "trace…", "explain the Y system"). Feed it the key symbol/file names and read its output (line-numbered source from many files in one call). If the question names nothing concrete, do one quick `codegraph_search`/`codegraph_context` to surface the names, then explore with them. Fill gaps with `codegraph_node`/Read — don't grep-and-read your way through; that's the loop explore replaces.
- **Delegating exploration to a subagent?** Tell it to call `codegraph_explore` first and trust the result. A generic "explore"-style agent defaults to grep+Read and treats codegraph as just a search index, throwing away the token savings.
- **Trust codegraph results.** They come from a full AST parse. Do NOT re-verify them with grep — that's slower, less accurate, and wastes context.
- **Don't grep first** when looking up a symbol by name. `codegraph_search` is faster and returns kind + location + signature in one call.
- **Index lag**: the file watcher debounces ~500ms behind writes; don't re-query immediately after editing a file in the same turn.

### If `.codegraph/` doesn't exist

The MCP server returns "not initialized." Ask the user: *"I notice this project doesn't have CodeGraph initialized. Want me to run `codegraph init -i` to build the index?"*
<!-- CODEGRAPH_END -->
