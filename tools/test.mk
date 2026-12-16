# Unit tests and PHPStan of the core and of every plugin built on it.
# One test cell = one Mautic version on one PHP version, e.g. `make test MAUTIC=7.3.0 PHP=8.5`.
MAUTIC ?= 5.2.0
PHP ?= 8.2
CELL_DIR = var/mautic-$(MAUTIC)-php-$(PHP)
DOCKER_RUN = docker run --rm --user $(shell id -u):$(shell id -g) --volume "$(CURDIR)":/app --workdir /app \
	--volume "$(abspath $(CORE_DIR))":/core:ro --env COMPOSER_VENDOR_DIR=$(CELL_DIR)/vendor
# Composer runs in its own image and resolves for the cell's PHP through platform.php; tests only load Mautic classes,
# so its runtime extensions are not needed.
COMPOSER_RUN = $(DOCKER_RUN) --env COMPOSER_HOME=/app/$(CELL_DIR)/composer-home \
	--env COMPOSER_CACHE_DIR=/app/var/composer-cache --env COMPOSER=$(CELL_DIR)/composer.json \
	--env COMPOSER_ROOT_VERSION=$(VERSION) composer:2

.PHONY: install test test-all phpstan phpstan-all

# Each cell gets its own composer.json copy, so its lock file pins exactly that Mautic.
$(CELL_DIR)/composer.json: composer.json
	mkdir -p $(CELL_DIR)
	cp composer.json $@
	$(COMPOSER_RUN) composer config platform.php $(PHP).99
	$(COMPOSER_RUN) composer require --no-update mautic/core-lib:$(MAUTIC)

install: $(CELL_DIR)/composer.json
	$(COMPOSER_RUN) composer update --no-interaction --no-progress --quiet --ignore-platform-req='ext-*'
	$(COMPOSER_RUN) composer show mautic/core-lib | grep --line-regexp 'versions : \* $(MAUTIC)' > /dev/null \
		|| { echo "mautic/core-lib is not $(MAUTIC)"; exit 1; }

test: install
	$(DOCKER_RUN) php:$(PHP)-cli php $(CELL_DIR)/vendor/bin/phpunit

# PHPStan runs on a current PHP and only reads the cell's code.
TOOLS_DIR = var/tools
$(TOOLS_DIR)/vendor/bin/phpstan:
	mkdir -p $(TOOLS_DIR)
	$(DOCKER_RUN) --env COMPOSER_HOME=/tmp/composer-home --env COMPOSER_CACHE_DIR=/app/var/composer-cache \
		--env COMPOSER_VENDOR_DIR=vendor composer:2 \
		composer --working-dir=$(TOOLS_DIR) require --quiet --no-interaction phpstan/phpstan:^2.1

phpstan: install $(TOOLS_DIR)/vendor/bin/phpstan
	$(DOCKER_RUN) php:8.5-cli php -d memory_limit=1G $(TOOLS_DIR)/vendor/bin/phpstan analyse --no-progress \
		--autoload-file=/core/tools/phpstan-autoload.php

test-all:
	$(MAKE) --no-print-directory test MAUTIC=5.2.0 PHP=8.2
	$(MAKE) --no-print-directory test MAUTIC=5.2.12 PHP=8.3
	$(MAKE) --no-print-directory test MAUTIC=6.0.10 PHP=8.2
	$(MAKE) --no-print-directory test MAUTIC=6.0.10 PHP=8.3
	$(MAKE) --no-print-directory test MAUTIC=7.0.2 PHP=8.2
	$(MAKE) --no-print-directory test MAUTIC=7.3.0 PHP=8.5

phpstan-all:
	$(MAKE) --no-print-directory phpstan MAUTIC=5.2.0 PHP=8.2
	$(MAKE) --no-print-directory phpstan MAUTIC=6.0.10 PHP=8.3
	$(MAKE) --no-print-directory phpstan MAUTIC=7.3.0 PHP=8.5
