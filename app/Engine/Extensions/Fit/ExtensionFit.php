<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Fit;

use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Fit\Dto\TriedPackage;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Composer\Autoload\ClassLoader;
use Composer\InstalledVersions;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Psr\Log\LoggerInterface;

/**
 * Tries each extension that was not tried against this code yet, and leaves out of the journal those that do not fit.
 */
final readonly class ExtensionFit
{
    /**
     * Where Composer writes the file of a class of a package.
     */
    private const string PACKAGE_PATTERN = '~vendor/(?:composer/\.\./)?([a-z0-9][a-z0-9_.-]*/[a-z0-9][a-z0-9_.-]*)/~';

    public function __construct(
        private Application $app,
        private Filesystem $files,
        private ExtensionList $list,
        private FitFile $verdicts,
        private FitTrial $trial,
        private LoggerInterface $log,
    ) {}

    /**
     * Tries those not tried yet, unless every extension is switched off, and takes the domains of those that do not fit
     * out of the list of the journal. An install or an update therefore ends with the journal running.
     */
    public function apply(ClassLoader $loader, Repository $config): void
    {
        $listed = $this->listedPackages($loader, $config);

        if (! $this->list->isSwitchedOff('all')) {
            $this->tryUntried([...$this->installedPackages(), ...$listed]);
        }

        $unfit = array_filter($listed, fn (TriedPackage $one): bool => $this->verdicts
            ->faultOf($one->package, $one->version)->isDefined());

        foreach ($unfit as $one) {
            $config->set('journal.domains', array_values(array_diff($config->get('journal.domains'), $one->domains)));
        }
    }

    /**
     * @param  list<TriedPackage>  $all
     */
    private function tryUntried(array $all): void
    {
        foreach ($all as $one) {
            if ($this->verdicts->hasTried($one->package, $one->version)) {
                continue;
            }

            $others = array_merge([], ...array_map(static fn (TriedPackage $other): array => $other->folders, $all));
            $fault = $this->trial->faultOf($one, $others);

            $this->verdicts->keep($one->package, $one->version, $one->isFromComposer, $fault);

            foreach ($fault as $missing) {
                $this->warn($one->package, $missing);
            }
        }
    }

    /**
     * Those installed from a link.
     *
     * @return list<TriedPackage>
     */
    private function installedPackages(): array
    {
        return array_map(static fn (InstalledExtension $entry): TriedPackage => new TriedPackage(
            $entry->package,
            $entry->commit,
            $entry->domains,
            [...$entry->extensionFolders(), ...$entry->domainFolders()],
        ), array_values(array_filter(
            $this->list->installed(),
            fn (InstalledExtension $entry): bool => ! $this->list->isSwitchedOff($entry->package),
        )));
    }

    /**
     * Those config/journal.php names that a Composer package brings.
     *
     * @param  ClassLoader  $loader
     * @param  Repository  $config
     * @return list<TriedPackage>
     */
    private function listedPackages(ClassLoader $loader, Repository $config): array
    {
        $domains = [];

        foreach ($config->get('journal.domains', []) as $domain) {
            $file = $loader->findFile($domain);

            $isPackaged = is_string($file) && preg_match(self::PACKAGE_PATTERN, $file, $found) === 1;

            if ($isPackaged && InstalledVersions::isInstalled($found[1])) {
                $domains[$found[1]][] = $domain;
            }
        }

        $packages = [];

        foreach ($domains as $package => $classes) {
            $packages[] = new TriedPackage(
                $package,
                (string) InstalledVersions::getReference($package),
                $classes,
                $this->foldersOf($package),
                isFromComposer: true,
            );
        }

        return $packages;
    }

    /**
     * The folder of each namespace the composer.json of the package declares.
     *
     * @param  string  $package
     * @return array<string, string>
     */
    private function foldersOf(string $package): array
    {
        $path = base_path("vendor/{$package}/composer.json");

        if (! $this->files->exists($path)) {
            return [];
        }

        $declared = $this->files->json($path)['autoload']['psr-4'] ?? [];
        $folders = [];

        foreach ($declared as $namespace => $folder) {
            if (is_string($folder)) {
                $folders[$namespace] = base_path("vendor/{$package}/".rtrim($folder, '/'));
            }
        }

        return $folders;
    }

    /**
     * Writes the warning once the app has booted, as the log of the journal sends its lines as jobs.
     */
    private function warn(string $package, string $fault): void
    {
        $this->app->booted(fn () => $this->log->warning(
            __('core.engine.extensions.fit.warn', [
                'package' => $package,
                'fault' => $fault,
            ]),
            [RecordSystemLogEntryData::COULD_NOT_WORK => true],
        ));
    }
}
