<?php

declare(strict_types=1);

use UAMSWeb\Aether\FilteredList\Display\StyleRegistry;

/**
 * `StyleRegistry` holds the display styles: the three built in, then any registered.
 *
 * @command  vendor/bin/pest tests/Unit/Display/StyleRegistryTest.php
 */
it('starts with cards, the compact list and the sortable table, each with its view', function (): void {
    // A new registry
    $styles = new StyleRegistry;

    // Expect the three in order, each found, with its own view
    expect($styles->options())->toBe(['cards' => 'Cards with filters', 'list' => 'Compact list', 'table' => 'Sortable table'])
        ->and($styles->has('list'))->toBeTrue()
        ->and($styles->view('cards'))->toBe('filtered_list.cards')
        ->and($styles->view('list'))->toBe('filtered_list.list')
        ->and($styles->view('table'))->toBe('filtered_list.table')
        ->and(StyleRegistry::DEFAULT)->toBe('cards');
});

it('adds a registered style after the built-in ones, with its label and view trimmed', function (): void {
    // Register two styles, one with padded label and view
    $styles = new StyleRegistry;
    $styles->register('gallery', '  Photo gallery ', ' my-addon::gallery  ');
    $styles->register('map_pins-2', 'Map', 'my-addon::map');

    // Expect both after the built-in styles, in registration order
    expect($styles->options())->toBe([
        'cards' => 'Cards with filters',
        'list' => 'Compact list',
        'table' => 'Sortable table',
        'gallery' => 'Photo gallery',
        'map_pins-2' => 'Map',
    ])
        ->and($styles->has('gallery'))->toBeTrue()
        ->and($styles->view('gallery'))->toBe('my-addon::gallery')
        ->and($styles->view('map_pins-2'))->toBe('my-addon::map');
});

it('replaces a style registered again, other than cards, in its place', function (): void {
    // Register the list again with another view
    $styles = new StyleRegistry;
    $styles->register('list', 'Plain list', 'my-addon::list');

    // Expect it replaced where it stood
    expect($styles->options())->toBe(['cards' => 'Cards with filters', 'list' => 'Plain list', 'table' => 'Sortable table'])
        ->and($styles->view('list'))->toBe('my-addon::list');
});

it('answers with the cards view, and not found, for a value that is not registered', function (mixed $slug): void {
    // A registry
    $styles = new StyleRegistry;

    // Expect the value not found, and the cards view in its place
    expect($styles->has($slug))->toBeFalse()
        ->and($styles->view($slug))->toBe('filtered_list.cards');
})->with([
    'a removed style' => ['gallery'],
    'a style in capitals' => ['TABLE'],
    'an empty value' => [''],
    'null' => [null],
    'a list' => [['table']],
]);

it('throws an exception naming the missing or wrong part, and registers nothing', function (string $slug, string $label, string $view, string $message): void {
    // Try the registration
    $styles = new StyleRegistry;

    // Expect the exception, and the styles unchanged
    expect(fn () => $styles->register($slug, $label, $view))->toThrow(InvalidArgumentException::class, $message)
        ->and($styles->options())->toBe(['cards' => 'Cards with filters', 'list' => 'Compact list', 'table' => 'Sortable table']);
})->with([
    'no slug' => ['', 'Gallery', 'my-addon::gallery', 'needs a slug of lowercase letters, digits, hyphens and underscores; "" is not one'],
    'a slug in capitals' => ['Gallery', 'Gallery', 'my-addon::gallery', '"Gallery" is not one'],
    'a slug with a space' => ['photo gallery', 'Gallery', 'my-addon::gallery', '"photo gallery" is not one'],
    'a slug starting with a hyphen' => ['-gallery', 'Gallery', 'my-addon::gallery', '"-gallery" is not one'],
    'a slug ending in a newline' => ["gallery\n", 'Gallery', 'my-addon::gallery', 'is not one'],
    'no label' => ['gallery', '', 'my-addon::gallery', 'The Filtered List display style "gallery" needs a label for the Display Style select.'],
    'a label of spaces' => ['gallery', '   ', 'my-addon::gallery', '"gallery" needs a label'],
    'no view' => ['gallery', 'Gallery', '', 'The Filtered List display style "gallery" needs a view to render its items.'],
    'a view of spaces' => ['gallery', 'Gallery', "\t ", '"gallery" needs a view'],
]);

it('keeps cards in place when a registration tries to replace it, valid or not', function (string $label, string $view, string $message): void {
    // Try to register cards again
    $styles = new StyleRegistry;

    // Expect the exception, and cards with its own label and view
    expect(fn () => $styles->register('cards', $label, $view))->toThrow(InvalidArgumentException::class, $message)
        ->and($styles->options()['cards'])->toBe('Cards with filters')
        ->and($styles->view('cards'))->toBe('filtered_list.cards')
        ->and(array_key_first($styles->options()))->toBe('cards');
})->with([
    'a complete entry' => ['Gallery cards', 'my-addon::cards', '"cards" is what a block falls back to, so it cannot be replaced'],
    'no label' => ['', 'my-addon::cards', '"cards" needs a label'],
    'no view' => ['Cards', '', '"cards" needs a view'],
]);
