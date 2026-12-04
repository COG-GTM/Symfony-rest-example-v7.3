# Symfony Sample

Building Symfony RESTful APIs using the latest Symfony, Doctrine, PHPUnit, etc. 

[![Build](https://github.com/hantsy/symfony-rest-sample/actions/workflows/build.yml/badge.svg)](https://github.com/hantsy/symfony-rest-sample/actions/workflows/build.yml)


## Docs

Go to the [online docs](https://hantsy.github.io/symfony-rest-sample/) to read the step-by-step guide.

## Build 

Prerequisites:

* PHP 8.4 or newer with the `ctype`, `iconv`, `intl`, `mbstring`, `pdo_pgsql`, `phar`, `tokenizer`, `dom`, `xml` and `xmlwriter` extensions (on Debian/Ubuntu `phar` and `tokenizer` come with `php8.4-cli` and the last three come in the `php8.4-xml` package). PHP 8.3 is not enough: `config/packages/doctrine.yaml` enables native lazy objects, and `composer install` stops with "Using native lazy objects requires PHP 8.4 or higher".
* [Composer](https://getcomposer.org/download/) 2.1 or newer (Symfony Flex needs Composer plugin API 2.1), plus `unzip` or the PHP `zip` extension to unpack the downloaded packages
* Docker with Docker Compose v2.1.1 or newer (for `up --wait`)
* [Symfony CLI](https://symfony.com/download)

Install the dependencies.

```
composer install
```

Start a Postgres database. The Compose service is named `database` and listens on `localhost:5432`, which is what `DATABASE_URL` in `.env` points at. `--wait` returns once the database passes its health check, so the next step does not race its startup.

```
docker compose up -d --wait database
```

The port is published on all host interfaces with the default credentials from `compose.yaml`, so only run this on a trusted network.

Create the schema and load the sample data.

```
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
```

`doctrine:fixtures:load -n` empties the tables before loading, so rerunning it deletes any posts and comments you created.

Run the application

```
symfony server:start
```

The API is served at http://127.0.0.1:8000, for example `curl http://127.0.0.1:8000/posts`.

Run the tests (the database must be running, migrated and loaded with the sample data: the post-list test expects the fixture post).

```
php bin/phpunit --no-coverage
```

`composer test` also writes coverage reports, so without Xdebug or PCOV installed it stops with "No tests executed!".

## Resources

* [Symfony Reference Document](https://symfony.com/doc/current/index.html)
* [New in Symfony 5.4: PHP Enumerations Support](https://symfony.com/blog/new-in-symfony-5-4-php-enumerations-support)
* [New Release: Doctrine ORM 2.11 with Enums, Virtual Columns, Read-Only Properties, Nested Attributes and more](https://www.doctrine-project.org/2022/01/11/orm-2.11.html)
* [Backed enumerations](https://www.php.net/manual/en/language.enumerations.backed.php)
* [PHP.watch: PHP 8.1 Enums](https://php.watch/versions/8.1/enums)
* [Stitcher.io: PHP 8.1 Enums](https://stitcher.io/blog/php-enums)

