Behat-SkipTestsExtension
=========================
[![License](https://poser.pugx.org/bex/behat-skip-tests/license)](https://packagist.org/packages/bex/behat-skip-tests)
[![Latest Stable Version](https://poser.pugx.org/bex/behat-skip-tests/version)](https://packagist.org/packages/bex/behat-skip-tests)
[![CI](https://github.com/tkotosz/behat-skip-tests/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/behat-skip-tests/actions/workflows/ci.yml)

Behat-SkipTestsExtension allows you to skip tests without excluding them from the output.

Requirements
------------

- PHP 8.1 or newer
- Behat 3.17 or newer, including Behat 4

For older PHP or Behat versions, use version 1 of this extension.

Installation
------------

Install it with composer:

```bash
composer require --dev bex/behat-skip-tests
```

Configuration
-------------

Enable the extension in `behat.php`:

```php
<?php

use Behat\Config\Config;
use Behat\Config\Extension;
use Behat\Config\Profile;
use Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension;

return (new Config())
    ->withProfile(
        (new Profile('default'))
            ->withExtension(new Extension(SkipTestsExtension::class))
    );
```

Behat 3 also reads `behat.yml`. Behat 4 reads only `behat.php`. In `behat.yml` the same looks like this:

```yml
default:
  extensions:
    Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension: ~
```

The extension has these settings. All of them are optional:

```php
new Extension(SkipTestsExtension::class, [
    // Skip the scenarios that have a skip tag. Default: true
    'skip_scenarios' => false,

    // Skip all scenarios of the features that have a skip tag. Default: true
    'skip_features' => false,

    // The skip tags. Default: ['pending', 'skip']
    'skip_tags' => ['myawesometag'],
])
```

The same settings in `behat.yml`:

```yml
default:
  extensions:
    Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension:
      skip_scenarios: false
      skip_features: false
      skip_tags: ['myawesometag']
```

Usage
-----

Add a skip tag to any feature, scenario, scenario outline or examples table to skip all steps within it.
By default you can use the `@pending` or `@skip` tags, but you can configure your own skip tags as well (see the
configuration above).

The skipped scenarios stay in the output and in the summary. A skipped scenario is counted as skipped, or as
undefined if it has undefined steps:

```
2 scenarios (1 passed, 1 skipped)
```

See the examples in the [scenario skipping](features/scenario-skipping.feature) and
[feature skipping](features/feature-skipping.feature) feature files.

Upgrading from version 1
------------------------

- Version 2 needs PHP 8.1 and Behat 3.17 or newer.
- Behat 4 doesn't accept the short extension name `Bex\Behat\SkipTestsExtension` anymore. Use the full class name
  `Bex\Behat\SkipTestsExtension\ServiceContainer\SkipTestsExtension` (works with Behat 3 too), and move the
  configuration to `behat.php`.

Development
-----------

The tests run Behat with this extension on small test projects. Run them with Docker:

```bash
docker compose run --rm php composer update
docker compose run --rm php bin/behat
```

Choose another PHP version with `PHP_VERSION`, for example the oldest supported one with the oldest dependencies:

```bash
PHP_VERSION=8.1 docker compose run --rm php composer update --prefer-lowest
PHP_VERSION=8.1 docker compose run --rm php bin/behat
```
