# Everything a vocative plugin needs to be built and tested. Its Makefile sets BUNDLE, CORE_DIR and CORE_VERSION and
# adds its own steps to `library::`, see README.
VERSION = $(shell sed -n "s/^ *'version' => '\(.*\)',$$/\1/p" Config/config.php)
BUILD_DIR = var/build
LOWEST_PHP = 8.2
LOWEST_E2E_IMAGE = mautic/mautic:5.2.12-apache
MAUTIC_IMAGE ?= $(LOWEST_E2E_IMAGE)
BUNDLE_LIBRARY = $(DOCKER_RUN) php:$(PHP)-cli php /core/tools/bundle.php
BUNDLE_NAMESPACE = MauticPlugin\$(BUNDLE)

.DEFAULT_GOAL = help
.PHONY: help ci library library-check zip e2e e2e-all e2e-composer

help:
	@echo "make ci                              all checks on the lowest and highest supported versions"
	@echo "make test [MAUTIC=$(MAUTIC)] [PHP=$(PHP)]   PHPUnit against that Mautic on that PHP"
	@echo "make phpstan [MAUTIC=…] [PHP=…]      PHPStan against that Mautic's code"
	@echo "make library                         refresh the copies of the core and of the library"
	@echo "make zip                             $(BUILD_DIR)/$(BUNDLE)-$(VERSION).zip from the working tree"
	@echo "make e2e [MAUTIC_IMAGE=…]            real Mautic in Docker with the unpacked zip: real emails vocalized"
	@echo "make e2e-all                         the same on Mautic 5.2, 6 and 7"
	@echo "make e2e-composer                    the same with the plugin installed and removed by Composer"
	@echo "With CORE_DIR=../mautic-vocative-core any of them uses that core instead of the released $(CORE_VERSION)"

include $(CORE_DIR)/tools/test.mk

# The copies are committed, so a plain copy or a Composer install of the repository works as it is.
library:: install
	$(BUNDLE_LIBRARY) /core/src 'Granam\MauticVocative' Core '$(BUNDLE_NAMESPACE)\Core'
	cp $(CORE_DIR)/LICENSE Core/LICENSE
	rm -rf Translations
	cp -r $(CORE_DIR)/Translations .

LIBRARY_DIRS = Core Library Translations
library-check: library
	@test -z "$$(git status --porcelain $(LIBRARY_DIRS))" \
		|| { git status --short $(LIBRARY_DIRS); echo "The copies differ from their sources, commit 'make library'"; exit 1; }

zip:
	$(CORE_DIR)/tools/package.sh $(BUILD_DIR) $(BUNDLE) $(VERSION)
	$(DOCKER_RUN) php:$(LOWEST_PHP)-cli sh -c \
		'find $(BUILD_DIR)/$(BUNDLE) -name "*.php" -print0 | xargs -0 -n 1 php -d display_errors=stderr -l > /dev/null'

e2e: zip
	cp -r $(CORE_DIR)/tools/e2e/SecondVocativeBundle $(BUILD_DIR)/
	$(BUNDLE_LIBRARY) /core/src 'Granam\MauticVocative' $(BUILD_DIR)/SecondVocativeBundle/Core \
		'MauticPlugin\SecondVocativeBundle\Core'
	cp -r $(CORE_DIR)/Translations $(BUILD_DIR)/SecondVocativeBundle/
	MAUTIC_IMAGE=$(MAUTIC_IMAGE) INSTALL=$(INSTALL) $(CORE_DIR)/tools/e2e/run.sh $(CURDIR) $(BUILD_DIR) $(BUNDLE)

e2e-all:
	$(MAKE) --no-print-directory e2e MAUTIC_IMAGE=$(LOWEST_E2E_IMAGE)
	$(MAKE) --no-print-directory e2e MAUTIC_IMAGE=mautic/mautic:6.0.10-apache
	$(MAKE) --no-print-directory e2e MAUTIC_IMAGE=mautic/mautic:7.2.4-apache

e2e-composer:
	$(MAKE) --no-print-directory e2e INSTALL=composer MAUTIC_IMAGE=$(LOWEST_E2E_IMAGE)
	$(MAKE) --no-print-directory e2e INSTALL=composer MAUTIC_IMAGE=mautic/mautic:7.2.4-apache

ci: test-all phpstan-all library-check e2e-all e2e-composer
