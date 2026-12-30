<?php

declare(strict_types=1);

namespace Tests\Support\Extensions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use ReflectionClass;
use Tests\Support\AffectedTests\ExtensionPackage;

/**
 * The extension the generated tests walk, and the one place that says what belongs to it. Without one, every subject of
 * the journal belongs.
 */
final class WalkedExtension
{
    /**
     * The variable that names the folder of the extension that is walked.
     */
    public const string PATH = 'JOURNAL_WALKED_EXTENSION';

    /**
     * The package read from the variable, once for a process.
     *
     * @var Option<ExtensionPackage>|null
     */
    private static Option|null $package = null;

    /**
     * The extension that is walked, with its classes made loadable; none in a run of the journal's own tests.
     *
     * @return Option<ExtensionPackage>
     */
    public static function package(): Option
    {
        return self::$package ??= self::read();
    }

    /**
     * Whether an extension is walked.
     */
    public static function isWalked(): bool
    {
        return self::package()->isDefined();
    }

    /**
     * Whether the class is one of those that are walked.
     *
     * @param  class-string  $class
     * @return bool
     */
    public static function includes(string $class): bool
    {
        foreach (self::package() as $package) {
            return str_starts_with((string) new ReflectionClass($class)->getFileName(), "{$package->path}/");
        }

        return true;
    }

    /**
     * Has the application run the domains of the extension, also when the journal does not list them.
     */
    public static function boot(Application $app): void
    {
        foreach (self::package() as $package) {
            $domains = self::domainsOf($package);

            $app->afterBootstrapping(LoadConfiguration::class, static function (Application $app) use ($domains): void {
                $config = $app->make(Repository::class);
                $listed = $config->get('journal.domains');

                $config->set('journal.domains', array_values(array_unique([...$listed, ...$domains])));
            });
        }
    }

    /**
     * The classes of the domains of the package.
     *
     * @param  ExtensionPackage  $package
     * @return list<string>
     */
    private static function domainsOf(ExtensionPackage $package): array
    {
        $names = $package->domains();
        $isOne = count($package->sourceFolders()) === 1;

        return array_map(
            static fn (string $name): string => $isOne
                ? "{$package->namespace}{$name}Domain"
                : "{$package->namespace}{$name}\\{$name}Domain",
            $names,
        );
    }

    /**
     * @return Option<ExtensionPackage>
     */
    private static function read(): Option
    {
        $path = (string) getenv(self::PATH);

        if ($path === '') {
            return new None();
        }

        $root = dirname(__DIR__, 3);
        $package = ExtensionPackage::at($root, $path);

        $package->registerAutoload(require "{$root}/vendor/autoload.php");

        return new Some($package);
    }
}
