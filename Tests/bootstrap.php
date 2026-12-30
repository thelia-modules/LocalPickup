<?php

declare(strict_types=1);

/*
 * Run from the root of a Thelia checkout (thelia/thelia) the module is installed in, against a
 * disposable database:
 *   php bin/test-prepare
 *   vendor/bin/phpunit -c phpunit.xml.dist --bootstrap local/modules/LocalPickup/Tests/bootstrap.php local/modules/LocalPickup/Tests
 */

require getcwd().'/tests/bootstrap.php';
