export COMPOSE_PROJECT_NAME := meetcal-wp-test
.PHONY: package test test-beta check down clean
package:
	python3 bin/package.py
test: package
	sh tests/run.sh
test-beta: package
	COMPOSE_PROJECT_NAME=meetcal-wp-beta WP_IMAGE=wordpress:beta WP_PORT=8897 sh tests/run.sh
check: package
	PLUGIN_CHECK=1 sh tests/run.sh
down:
	docker compose down
clean:
	docker compose down -v
	docker compose -p meetcal-wp-beta down -v

.PHONY: browser screenshots
browser: package
	BROWSER=1 sh tests/run.sh
screenshots: package
	CAPTURE=1 BROWSER=1 sh tests/run.sh

.PHONY: assets release
assets:
	python3 bin/assets.py
release: package assets
