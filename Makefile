VERSION = 1.0.3
CORE_DIR = .

.PHONY: ci
ci: test-all phpstan-all

include tools/test.mk
