<?php

declare(strict_types=1);

use Illuminate\View\FileViewFinder;
use Statamic\Facades\Addon;
use UAMSWeb\Aether\FilteredList\ServiceProvider;

/**
 * The add-on boots inside a minimal Statamic.
 *
 * @command  vendor/bin/pest tests/Integration/ServiceProviderTest.php
 */
it('is discovered by Statamic as an add-on', function (): void {
    // Expect the add-on among those Statamic booted
    expect(Addon::all()->map->package()->all())->toContain('uams-web/aether-filtered-list');
});

it('publishes its config file to config/filtered-list.php under the tag the README names', function (): void {
    // Read the paths published under the config tag
    $paths = ServiceProvider::pathsToPublish(null, 'aether-filtered-list-config');

    // Expect the package config to publish to the app's config directory
    expect(array_map(realpath(...), array_keys($paths)))->toBe([realpath(__DIR__.'/../../config/filtered-list.php')])
        ->and(array_values($paths))->toBe([config_path('filtered-list.php')]);
});

it('merges the config defaults under the filtered-list key', function (): void {
    // Expect every shipped default under the key
    expect(config('filtered-list'))->toBe([
        'source_collection' => 'tables',
        'table_field' => 'table_data',
        'filter_max_length' => 40,
        'filter_max_choices' => 12,
        'yes_values' => ['yes', 'y', 'x', 'true', '1'],
        'no_values' => ['no', 'n', 'false', '0'],
        'checkbox_max_choices' => 8,
    ]);
});

it('loads its views under the aether-filtered-list namespace', function (): void {
    // Read the directories the finder holds for the namespace
    $finder = app('view')->getFinder();
    $paths = $finder instanceof FileViewFinder ? $finder->getHints()['aether-filtered-list'] ?? [] : [];

    // Resolve each, so a difference in separators cannot fail the comparison
    $resolved = array_map(static fn (mixed $path): string|false => is_string($path) ? realpath($path) : false, $paths);

    // Expect the namespace to point at the add-on's views directory
    expect($finder)->toBeInstanceOf(FileViewFinder::class)
        ->and($resolved)->toContain(realpath(__DIR__.'/../../resources/views'));
});
