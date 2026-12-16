VERSION = 1.0.1
CORE_DIR = .

.PHONY: ci
ci: test-all phpstan-all

include tools/test.mk
