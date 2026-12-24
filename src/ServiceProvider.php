<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList;

use Statamic\Providers\AddonServiceProvider;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. It merges and publishes the `filtered-list` config, and
 * Statamic loads the views in `resources/views` under the `aether-filtered-list`
 * namespace, the package name without its vendor.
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
     * Merge the config defaults under the `filtered-list` key.
     *
     * Statamic merges an add-on's config only from a file named after the
     * package handle, `aether-filtered-list`; this add-on uses the shorter
     * `filtered-list` key, so it merges the file itself.
     */
    public function register(): void
    {
        // Merge the defaults; the host's own keys win
        $this->mergeConfigFrom(self::configPath(), self::CONFIG_KEY);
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
    }

    /**
     * The path of the add-on's config file.
     */
    public static function configPath(): string
    {
        return __DIR__.'/../config/'.self::CONFIG_KEY.'.php';
    }
}
