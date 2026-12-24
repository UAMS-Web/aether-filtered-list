<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList;

use Illuminate\Support\Facades\View;
use Statamic\Providers\AddonServiceProvider;
use UAMSWeb\Aether\FilteredList\Display\StyleRegistry;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. It merges and publishes the `filtered-list` config, and
 * Statamic loads the views in `resources/views` under the `aether-filtered-list`
 * namespace, the package name without its vendor, serves `resources/fieldsets/`
 * as `aether-filtered-list::<handle>`, and finds the `Fieldtypes` classes by
 * itself. `bootAddon()` also serves the block's view under the name the page
 * builder's templates call, offers the block's script and stylesheet for publishing,
 * and registers the Filtered List block with the page builder.
 */
class ServiceProvider extends AddonServiceProvider
{
    /**
     * The key the config is merged under, and the name of the published file.
     */
    public const string CONFIG_KEY = 'filtered-list';

    /**
     * The tag the host publishes the config with.
     */
    public const string CONFIG_TAG = 'aether-filtered-list-config';

    /**
     * The block this add-on adds to the page builder replicator, which is also its
     * fieldset's handle and the name of its view.
     */
    public const string BLOCK = 'uamsweb_block_filtered_list';

    /**
     * The block's front-end script, relative to the host's public directory once published.
     */
    public const string SCRIPT = 'vendor/aether-filtered-list/frontend/filtered-list.js';

    /**
     * The block's stylesheet, relative to the host's public directory once published.
     */
    public const string STYLESHEET = 'vendor/aether-filtered-list/frontend/filtered-list.css';

    /**
     * The tag the add-on's built files publish under: its Statamic slug, which `statamic:install`
     * publishes after a `composer update`.
     */
    public const string ASSETS_TAG = 'aether-filtered-list';

    /**
     * The collection the block reads tables from when the config names none.
     */
    public const string DEFAULT_SOURCE_COLLECTION = 'tables';

    /**
     * The Vite build of the Control Panel assets. `input` and `publicDirectory`
     * must match `vite.config.js`; the built files are committed under
     * `resources/dist`.
     *
     * @var array{input: list<string>, publicDirectory: string}
     */
    // A property default holds no executable line, so coverage reports each item as uncovered
    // although tests/Unit/ViteBuildTest.php pins the whole array against vite.config.js.
    // The one marker below removes all four item mutants, for that one reason.
    // check-mutate-ignore-breadth reports a marker that removes more than one, so it is recorded
    // in tests/mutate-ignore-breadth.baseline.json; remove that entry when the marker goes.
    // @pest-mutate-ignore: RemoveArrayItem
    protected $vite = [
        'input' => [
            'resources/js/cp.js',
            'resources/css/cp.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    /**
     * Merge the config defaults under the `filtered-list` key, and bind the display style
     * registry.
     *
     * Statamic merges an add-on's config only from a file named after the
     * package handle, `aether-filtered-list`; this add-on uses the shorter
     * `filtered-list` key, so it merges the file itself.
     */
    public function register(): void
    {
        // Merge the defaults; the host's own keys win
        $this->mergeConfigFrom(self::configPath(), self::CONFIG_KEY);

        // Hold one registry of display styles, which another add-on's provider adds to
        $this->app->singleton(StyleRegistry::class);
    }

    /**
     * Boot the add-on once Statamic has booted.
     */
    public function bootAddon(): void
    {
        // Offer the config file for publishing to the host's config directory
        $this->publishes([
            self::configPath() => config_path(self::CONFIG_KEY.'.php'),
        ], self::CONFIG_TAG);

        // Offer the block's script and stylesheet for publishing to the host's public directory, under the tag
        // that publishes the add-on's other built assets
        $this->publishes([
            self::frontendPath() => public_path(dirname(self::SCRIPT)),
        ], self::ASSETS_TAG);

        // Serve the block's view under the name the page builder's templates call, after the
        // host's views: a host that carries its own copy keeps it
        View::addLocation(__DIR__.'/../resources/views');

        // Offer the block in the page builder
        self::registerWithPageBuilder($this->app->make(BlockRegistry::class));
    }

    /**
     * Register the block on the page builder's registry.
     *
     * @param  BlockRegistry  $registry  The registry the page builder binds.
     */
    public static function registerWithPageBuilder(BlockRegistry $registry): void
    {
        // The Filtered List block, in the page builder's Interactive group, the registry's default
        $registry->registerBlock(self::BLOCK, 'aether-filtered-list::'.self::BLOCK, [
            'display' => 'Filtered List',
            'instructions' => 'A searchable, filterable list of cards, a compact list or a sortable table, read from a table entry',
            'icon' => 'filter',
        ]);
    }

    /**
     * The collection the block reads tables from: the `filtered-list.source_collection`
     * config, or `tables` when that is not a non-empty string.
     */
    public static function sourceCollection(): string
    {
        // Read the configured collection, keeping the default for a value of the wrong type
        $collection = config(self::CONFIG_KEY.'.source_collection');

        return is_string($collection) && $collection !== '' ? $collection : self::DEFAULT_SOURCE_COLLECTION;
    }

    /**
     * The path of the add-on's config file.
     */
    public static function configPath(): string
    {
        return __DIR__.'/../config/'.self::CONFIG_KEY.'.php';
    }

    /**
     * The directory holding the built script and stylesheet, which `vite.frontend.config.js` writes.
     */
    public static function frontendPath(): string
    {
        return __DIR__.'/../resources/dist/frontend';
    }

    /**
     * The URL of the published front-end script, with a version taken from its contents so a
     * browser fetches it again after an update.
     */
    public static function scriptUrl(): string
    {
        return self::versionedUrl(self::SCRIPT);
    }

    /**
     * The URL of the published stylesheet, with a version taken from its contents so a browser
     * fetches it again after an update.
     */
    public static function stylesheetUrl(): string
    {
        return self::versionedUrl(self::STYLESHEET);
    }

    /**
     * The URL of a published front-end file, with `?v=` and a hash of the built file's contents.
     *
     * @param  string  $published  The file's path under the host's public directory.
     */
    private static function versionedUrl(string $published): string
    {
        // hash_file() returns false only when the file cannot be read, and the built files ship with the add-on, so the cast is for the type alone
        // @pest-mutate-ignore: RemoveStringCast
        $hash = (string) hash_file('xxh32', self::frontendPath().'/'.basename($published));

        return asset($published).'?v='.$hash;
    }
}
