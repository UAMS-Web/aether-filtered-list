<?php

declare(strict_types=1);

use UAMSWeb\Aether\FilteredList\ServiceProvider;
use UAMSWeb\Aether\FilteredList\Tests\Fixtures\ArchViolation;

/**
 * The add-on's code ships no debugging or process-ending call.
 *
 * `arch()` is static and reads direct references only: a class name built in a
 * string or reached by dynamic dispatch is not seen, and a passing rule says
 * nothing about behavior. A rule to keep `src/` out of the host site's `App\`
 * namespace is not here: the matcher did not report a reference to a class in
 * that namespace in this package, so such a rule could not fail.
 *
 * @command  vendor/bin/pest tests/Unit/ArchitectureTest.php
 */
arch('the add-on ships no debugging or process-ending call')
    ->expect('UAMSWeb\Aether\FilteredList')
    ->not->toUse(['dd', 'dump', 'var_dump', 'print_r', 'ray', 'die', 'exit', 'eval'])
    ->ignoring('UAMSWeb\Aether\FilteredList\Tests');

// Control for the call rule: the matcher sees a debugging call where one is made
arch('the call check sees a debugging call where one is made')
    ->expect(ArchViolation::class)
    ->toUse('var_dump');

arch('the table parser makes no framework call')
    ->expect('UAMSWeb\\Aether\\FilteredList\\Table')
    ->not->toUse(['Illuminate', 'Statamic', 'app', 'config', 'resolve', 'collect']);

// Control for the framework rule: the matcher sees a framework class where one is used
arch('the framework check sees a framework class where one is used')
    ->expect(ServiceProvider::class)
    ->toUse('Statamic');
