app_name=foldercast
project_dir=$(CURDIR)/../$(app_name)
build_dir=$(CURDIR)/build/artifacts
appstore_dir=$(build_dir)/appstore
source_dir=$(build_dir)/source
sign_dir=$(build_dir)/sign
package_name=$(app_name)
cert_dir=$(HOME)/.nextcloud/certificates
version=$(shell grep "<version>" appinfo/info.xml | sed -e 's/.*<version>\(.*\)<\/version>.*/\1/')

# Auto-detect composer: local or docker
COMPOSER_BIN := $(shell command -v composer 2> /dev/null)
ifndef COMPOSER_BIN
    COMPOSER_CMD = docker run --rm --user $(shell id -u):$(shell id -g) -v $(CURDIR):/app -w /app composer
else
    COMPOSER_CMD = composer
endif

all: appstore

clean:
	rm -rf $(build_dir)
	rm -rf node_modules
	rm -rf vendor
	rm -rf js/* css/*

composer:
	$(COMPOSER_CMD) install --no-dev -o --no-scripts

npm:
	npm ci --legacy-peer-deps
	npm run build

validate-info:
	@curl -sSL https://apps.nextcloud.com/schema/apps/info.xsd -o /tmp/foldercast-info.xsd && \
	xmllint --schema /tmp/foldercast-info.xsd appinfo/info.xml --noout && \
	rm -f /tmp/foldercast-info.xsd

appstore: clean composer npm
	mkdir -p $(appstore_dir)
	mkdir -p $(source_dir)
	rsync -a \
	--exclude=.git \
	--exclude=.github \
	--exclude=.gitignore \
	--exclude=.travis.yml \
	--exclude=.scrutinizer.yml \
	--exclude=.agent \
	--exclude=.vscode \
	--exclude=.idea \
	--exclude=.php-cs-fixer* \
	--exclude=eslint.config.* \
	--exclude=.eslintrc* \
	--exclude=AGENT_TASKS.md \
	--exclude=CONTRIBUTING.md \
	--exclude=composer.json \
	--exclude=composer.lock \
	--exclude=package.json \
	--exclude=package-lock.json \
	--exclude=vite.config.mjs \
	--exclude=vite.config.js \
	--exclude=webpack.config.js \
	--exclude=webpack.js \
	--exclude=node_modules \
	--exclude=tests \
	--exclude=src \
	--exclude=vendor-bin \
	--exclude=build \
	--exclude=Makefile \
	--exclude=docker-compose*.yml \
	--exclude=docs \
	--exclude=nextcloud_data \
	--exclude=*.log \
	--exclude=*.map \
	--exclude=todo.md \
	--exclude=TODO.md \
	--exclude=rector.php \
	--exclude=psalm.xml \
	--exclude=phpstan.neon \
	--exclude=openapi.json \
	--exclude=stylelint.config.cjs \
	--exclude=vendor/james-heinrich/getid3/helperapps \
	--exclude=vendor/james-heinrich/getid3/changelog.txt \
	--exclude=vendor/james-heinrich/getid3/structure.txt \
	--exclude=vendor/james-heinrich/getid3/readme.txt \
	--exclude=vendor/james-heinrich/getid3/dependencies.txt \
	. $(source_dir)/$(app_name)
	@if [ -f "$(cert_dir)/$(app_name).key" ] && [ -f "$(cert_dir)/$(app_name).crt" ] && command -v occ >/dev/null 2>&1; then \
		occ integrity:sign-app --privateKey="$(cert_dir)/$(app_name).key" --certificate="$(cert_dir)/$(app_name).crt" --path="$(source_dir)/$(app_name)"; \
	else \
		echo "WARNING: App package is NOT signed (missing $(cert_dir)/$(app_name).key/.crt or occ). Signing is required before uploading to apps.nextcloud.com."; \
	fi
	tar -czf $(appstore_dir)/$(app_name)-$(version).tar.gz -C $(source_dir) $(app_name)
	@echo "Archive created at $(appstore_dir)/$(app_name)-$(version).tar.gz"

.PHONY: all clean composer npm appstore doctor validate-info test-php test-js test-all lint-php

doctor:
	@echo "Branch: $$(git branch --show-current)"
	@if find .git -name '*conflicted copy*' -print | grep -q . ; then \
		echo "ERROR: conflicted copy files are still present in .git"; \
		exit 1; \
	fi
	@echo "Git sanity: OK"

lint-php:
	$(COMPOSER_CMD) psalm

test-php:
	docker run --rm -v $(CURDIR):/app -w /app php:8.3-cli sh -lc "find lib appinfo -name '*.php' -print0 | xargs -0 -n1 php -l"
	$(COMPOSER_CMD) test:unit

test-js:
	docker run --rm --user $$(id -u):$$(id -g) -v $(CURDIR):/app -w /app node:22 sh -lc "npm ci --legacy-peer-deps && npm run build"

test-all: doctor test-php test-js

dev-up:
	docker compose -f docker-compose.dev.yml up -d
	@echo "Nextcloud running at http://localhost:8080"

dev-down:
	docker compose -f docker-compose.dev.yml down

dev-logs:
	docker compose -f docker-compose.dev.yml logs -f app

dev-occ:
	docker compose -f docker-compose.dev.yml exec --user www-data app php occ $(ARGS)

dev-repair:
	docker compose -f docker-compose.dev.yml exec --user www-data app php occ maintenance:repair
	docker compose -f docker-compose.dev.yml exec --user www-data app php occ app:enable foldercast || true

.PHONY: dev-up dev-down dev-logs dev-occ dev-repair
