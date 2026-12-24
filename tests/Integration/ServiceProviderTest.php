<?php

declare(strict_types=1);

use Illuminate\View\FileViewFinder;
use Statamic\Facades\Addon;
use UAMSWeb\Aether\FilteredList\Display\StyleRegistry;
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

it('publishes the built script to public/vendor/aether-filtered-list/frontend under the add-on’s own tag', function (): void {
    // Read the paths published under the tag the host's install publishes
    $paths = ServiceProvider::pathsToPublish(null, 'aether-filtered-list');
    expect(Addon::get('uams-web/aether-filtered-list')->slug())->toBe(ServiceProvider::ASSETS_TAG);
    $frontend = array_filter($paths, static fn (mixed $to): bool => is_string($to) && str_ends_with(str_replace('\\', '/', $to), '/frontend'));

    // Expect the built directory, holding the script, to publish beside the add-on's other assets
    expect(array_map(realpath(...), array_keys($frontend)))->toBe([realpath(__DIR__.'/../../resources/dist/frontend')])
        ->and(array_values($frontend))->toBe([public_path('vendor/aether-filtered-list/frontend')])
        ->and(is_file(ServiceProvider::frontendPath().'/filtered-list.js'))->toBeTrue()
        ->and(is_file(ServiceProvider::frontendPath().'/filtered-list.css'))->toBeTrue();
});

it('versions the script URL by the built file’s contents', function (): void {
    // Read the URL and the hash of the built file
    $hash = hash_file('xxh32', ServiceProvider::frontendPath().'/filtered-list.js');

    // Expect the published path with the hash as its version
    expect(ServiceProvider::scriptUrl())->toBe(asset('vendor/aether-filtered-list/frontend/filtered-list.js').'?v='.$hash);
});

it('versions the stylesheet URL by the built file’s contents', function (): void {
    // Read the hash of the built stylesheet, which differs from the script's
    $hash = hash_file('xxh32', ServiceProvider::frontendPath().'/filtered-list.css');
    expect($hash)->not->toBe(hash_file('xxh32', ServiceProvider::frontendPath().'/filtered-list.js'));

    // Expect the published path with the hash as its version
    expect(ServiceProvider::stylesheetUrl())->toBe(asset('vendor/aether-filtered-list/frontend/filtered-list.css').'?v='.$hash);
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

it('holds one display style registry, so a style one provider registers reaches the block', function (): void {
    // Register a style on the registry the container gives
    app(StyleRegistry::class)->register('gallery', 'Photo gallery', 'fl-test::gallery');

    // Expect the next resolution to be the same registry, holding it
    expect(app(StyleRegistry::class))->toBe(app(StyleRegistry::class))
        ->and(app(StyleRegistry::class)->has('gallery'))->toBeTrue();
});
