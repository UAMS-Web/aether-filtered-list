<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Tests;

use Illuminate\Foundation\Application;
use Statamic\Addons\Manifest;
use Statamic\Testing\AddonTestCase;
use UAMSWeb\Aether\Fieldtypes\ServiceProvider as FieldtypesServiceProvider;
use UAMSWeb\Aether\FilteredList\ServiceProvider;
use UAMSWeb\Aether\PageBuilder\ServiceProvider as PageBuilderServiceProvider;
use UAMSWeb\Aether\Shared\ServiceProvider as SharedServiceProvider;

/**
 * Base class for the Integration suite: boots a minimal Statamic through
 * Orchestra Testbench with this add-on and the add-ons its block reads, booted
 * as add-ons in the order a host boots them.
 */
abstract class TestCase extends AddonTestCase
{
    /**
     * The add-on provider Statamic's test case registers before each test.
     *
     * @var string Class name of this add-on's service provider.
     */
    protected string $addonServiceProvider = ServiceProvider::class;

    /**
     * The installed add-ons the block's fieldset reads, in boot order: the
     * fieldtypes it uses (such as `true_false`), the shared fieldsets it imports
     * from, and the page builder, whose registry, fieldtypes and fieldsets it uses.
     *
     * @var list<class-string>
     */
    public const array DEPENDENCY_PROVIDERS = [
        FieldtypesServiceProvider::class,
        SharedServiceProvider::class,
        PageBuilderServiceProvider::class,
    ];

    /**
     * Give each parallel worker its own add-on manifest.
     *
     * Testbench's workers share one application skeleton, and Testbench gives each
     * its own `services.php` and `packages.php` but not Statamic's `addons.php`.
     * On Windows two workers rewriting that file at once can fail with "Access is
     * denied" (UAMS-Web/aether-logo-list#89). Statamic reads `STATAMIC_ADDONS_CACHE`
     * when its provider registers, so it is set on every boot before that:
     * Testbench calls this method ahead of registering providers, while
     * `getEnvironmentSetUp()` runs after they have registered.
     *
     * It also registers the providers of the add-ons the block reads directly before
     * this add-on's, as a host does, so the page builder's block registry is bound
     * and already holds the blocks it ships when this add-on registers its own.
     *
     * @param  Application  $app  The application being configured.
     * @return array<int, class-string> The providers to register, in boot order.
     */
    #[\Override]
    protected function getPackageProviders($app)
    {
        // Point Statamic's add-on manifest at this worker's file, if any
        $manifest = self::addonsCachePath($_SERVER['TEST_TOKEN'] ?? null);
        if ($manifest !== null) {
            $_SERVER['STATAMIC_ADDONS_CACHE'] = $manifest;
        }

        // Put the providers of the add-ons the block reads directly before this add-on's
        $providers = parent::getPackageProviders($app);
        $at = array_search($this->addonServiceProvider, $providers, true);
        array_splice($providers, $at === false ? \count($providers) : $at, 0, self::DEPENDENCY_PROVIDERS);

        return $providers;
    }

    /**
     * Give each parallel worker its own license-check cache, after Statamic's
     * test case sets the shared one.
     *
     * Every authenticated Control Panel page asks Statamic's license check, which
     * takes a file lock in the `outpost` cache store. Statamic's `AddonTestCase`
     * points that store at one directory for every worker, so on Windows a worker
     * opening the lock file while another holds it fails with "Permission denied",
     * failing whichever test was rendering a page (UAMS-Web/aether-multisite-forms#126). A directory per worker
     * keeps the lock and the cached response apart, and still keeps the response
     * between tests, so the check does not reach the network on every test.
     *
     * Statamic sets the store here rather than in `defineEnvironment()`, which runs
     * first, so the override must follow the parent call.
     *
     * @param  Application  $app  The application being configured.
     */
    #[\Override]
    protected function getEnvironmentSetUp($app): void
    {
        // Let Statamic's test case configure the environment first
        parent::getEnvironmentSetUp($app);

        // List the add-ons the block reads in the manifest beside this one, so Statamic boots each
        // as an add-on: their fieldtypes, their fieldsets' namespaces and the blocks they ship
        $manifest = $app->make(Manifest::class);
        foreach (self::DEPENDENCY_PROVIDERS as $provider) {
            $manifest->manifest = [...$manifest->manifest ?? [], ...self::manifestEntry($provider)];
        }

        // Point the license-check cache at this worker's directory, if any
        $path = self::outpostCachePath($_SERVER['TEST_TOKEN'] ?? null);
        if ($path !== null) {
            $app['config']->set('cache.stores.outpost.path', $path);
        }
    }

    /**
     * An installed add-on's manifest entry, read from its `composer.json` the way
     * Statamic's test case builds the entry for this add-on.
     *
     * Statamic's test case lists only the add-on under test, and runs an add-on
     * provider's `bootAddon()` only for a listed add-on.
     *
     * @param  class-string  $provider  The add-on's service provider, in its `src` directory.
     * @return array<string, array{id: string, slug: ?string, version: string, namespace: string, autoload: string, provider: class-string}> The entry, keyed by package name.
     */
    public static function manifestEntry(string $provider): array
    {
        // Read the installed package's composer.json beside its provider
        $directory = \dirname((string) new \ReflectionClass($provider)->getFileName(), 2);
        $json = json_decode((string) file_get_contents($directory.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($json) || ! is_string($json['name'] ?? null)) {
            throw new \RuntimeException("The composer.json beside {$provider} has no package name.");
        }

        // Describe it as Statamic describes this add-on
        $namespace = substr($provider, 0, (int) strrpos($provider, '\\'));
        $autoload = data_get($json, ['autoload', 'psr-4', $namespace.'\\']);
        $slug = data_get($json, 'extra.statamic.slug');

        return [$json['name'] => [
            'id' => $json['name'],
            'slug' => is_string($slug) ? $slug : null,
            'version' => 'dev-main',
            'namespace' => $namespace,
            'autoload' => is_string($autoload) ? $autoload : 'src/',
            'provider' => $provider,
        ]];
    }

    /**
     * The license-check cache directory for a parallel worker token, or null
     * outside a parallel run.
     *
     * @param  mixed  $token  The parallel worker token, or null outside a parallel run.
     * @return ?string The worker's cache directory, or null without a usable token.
     */
    public static function outpostCachePath(mixed $token): ?string
    {
        return is_string($token) || is_int($token) ? storage_path("framework/cache/outpost-data-{$token}") : null;
    }

    /**
     * The add-on manifest path for a parallel worker token, or null outside a
     * parallel run. It is relative to the application's base path, because
     * Statamic treats a Windows drive path as relative.
     *
     * @param  mixed  $token  The parallel worker token, or null outside a parallel run.
     * @return ?string The worker's manifest path, or null without a usable token.
     */
    public static function addonsCachePath(mixed $token): ?string
    {
        return is_string($token) || is_int($token) ? "bootstrap/cache/test_{$token}_addons.php" : null;
    }

    /**
     * Give the application an encryption key, which a Control Panel request
     * needs for its session, and register the REST and GraphQL routes.
     *
     * @param  Application  $app  The application being configured.
     */
    protected function defineEnvironment($app): void
    {
        // Set an encryption key for the session
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));

        // Statamic registers the REST and GraphQL routes while booting, and only when
        // enabled, so they are enabled here; which resources they expose, and the Pro
        // edition they require, are read per request and left to each test.
        $app['config']->set('statamic.api.enabled', true);
        $app['config']->set('statamic.graphql.enabled', true);
    }
}
