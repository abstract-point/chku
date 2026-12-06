DEV_COMPOSE := infra/docker/dev/docker-compose.yml
PROD_COMPOSE := infra/docker/prod/docker-compose.yml
BACKEND_ENV := apps/chku-backend/.env
DOCKER_COMPOSE := docker compose --env-file $(BACKEND_ENV)
DEV_DOCKER_COMPOSE := $(DOCKER_COMPOSE) -f $(DEV_COMPOSE)
PROD_DOCKER_COMPOSE := $(DOCKER_COMPOSE) -f $(PROD_COMPOSE)

.PHONY: dev dev-build dev-down dev-logs prod prod-build prod-down prod-logs backend-install backend-key backend-migrate backend-shell backend-test deploy backup backup-local backup-restic backup-db backup-storage restore-db

dev:
	$(DEV_DOCKER_COMPOSE) up -d --build

dev-build:
	$(DEV_DOCKER_COMPOSE) build

dev-down:
	$(DEV_DOCKER_COMPOSE) down

dev-logs:
	$(DEV_DOCKER_COMPOSE) logs -f

prod:
	SENTRY_RELEASE=$$(git rev-parse HEAD) $(PROD_DOCKER_COMPOSE) up -d --build --pull always

prod-build:
	$(PROD_DOCKER_COMPOSE) build

prod-down:
	$(PROD_DOCKER_COMPOSE) down

prod-logs:
	$(PROD_DOCKER_COMPOSE) logs -f

backend-install:
	$(DEV_DOCKER_COMPOSE) run --rm backend composer install

backend-key:
	$(DEV_DOCKER_COMPOSE) run --rm backend php artisan key:generate

backend-migrate:
	$(DEV_DOCKER_COMPOSE) exec backend php artisan migrate

backend-fresh:
	$(DEV_DOCKER_COMPOSE) exec backend php artisan migrate:fresh --seed

backend-shell:
	$(DEV_DOCKER_COMPOSE) exec backend sh

backend-test:
	$(DEV_DOCKER_COMPOSE) exec backend php artisan test

deploy:
	infra/deploy/deploy.sh

backup:
	infra/scripts/backup.sh

backup-local:
	infra/scripts/backup-local.sh

backup-restic:
	@[ -n "$(SNAPSHOT)" ] || { echo "Usage: make backup-restic SNAPSHOT=/path/to/snapshot" >&2; exit 1; }
	infra/scripts/backup-restic.sh "$(SNAPSHOT)"

backup-db:
	infra/scripts/backup-db.sh

backup-storage:
	infra/scripts/backup-storage.sh

restore-db:
	infra/scripts/restore-db.sh
