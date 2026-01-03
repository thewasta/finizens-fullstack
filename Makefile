.PHONY: up down init

up:
	@echo 'Starting MySQL...'
	@docker run -d --rm --name finizens_mysql \
		-e MYSQL_ROOT_PASSWORD=password \
		-e MYSQL_DATABASE=finizens \
		-p 3306:3306 mysql:8.0
	@echo 'Waiting for MySQL to be ready...'
	@until docker exec finizens_mysql mysql -uroot -ppassword -e "SELECT 1" >/dev/null 2>&1; do sleep 1; done
	@echo 'MySQL ready!'

down:
	@docker stop finizens_mysql 2>/dev/null || true

init: up
	@php bin/console doctrine:database:create --if-not-exists
	@php bin/console doctrine:database:create --if-not-exists --env=test
	@php bin/console doctrine:migrations:migrate --no-interaction
	@php bin/console doctrine:migrations:migrate --no-interaction --env=test
	@php bin/console app:seed
	@php -S 127.0.0.1:8000 -t public
