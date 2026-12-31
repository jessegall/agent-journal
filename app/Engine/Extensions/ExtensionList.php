<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\Fit\FitFile;
use App\Engine\Options\Option;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Composer\Autoload\ClassLoader;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The extensions this version of the journal was built with, as extensions/installed.json names them. It is read before
 * the other providers register, so with nothing but the file system, and its warnings wait until the app has booted.
 */
final readonly class ExtensionList
{
    /**
     * The file the build and the update write, from the root of the journal.
     */
    public const string FILE = 'extensions/installed.json';

    /**
     * What switches off every extension.
     */
    private const string EVERY_EXTENSION = 'all';

    public function __construct(
        private Application $app,
        private Filesystem $files,
        private LoggerInterface $log,
        private FitFile $verdicts,
        #[Config('journal.extensions_off')]
        private string $switchedOff,
    ) {}

    /**
     * Those that take part: not left out by the build, and not switched off from outside with JOURNAL_EXTENSIONS_OFF.
     *
     * @return list<InstalledExtension>
     */
    public function active(): array
    {
        return array_values(array_filter($this->installed(), $this->takesPart(...)));
    }

    /**
     * Whether JOURNAL_EXTENSIONS_OFF switches the package off.
     */
    public function isSwitchedOff(string $package): bool
    {
        $off = array_map(trim(...), explode(',', $this->switchedOff));

        return in_array(self::EVERY_EXTENSION, $off, true) || in_array($package, $off, true);
    }

    /**
     * Gives their classes to the loader, and their domains and data folders to the config.
     */
    public function register(ClassLoader $loader, Repository $config): void
    {
        foreach ($this->active() as $extension) {
            $folders = $extension->domainFolders();
            $all = [...$extension->extensionFolders(), ...$folders];

            if (! array_all($all, $this->files->isDirectory(...))) {
                $this->warn(__('core.engine.extensions.list.register.warn', ['package' => $extension->package]));

                continue;
            }

            foreach ($all as $namespace => $folder) {
                $loader->addPsr4($namespace, $folder);
            }

            foreach ($extension->domains as $domain) {
                $config->push('journal.domains', $domain);
            }

            foreach ($folders as $folder) {
                $config->push('data.structure_caching.directories', $folder);
            }
        }
    }

    /**
     * Every extension the file names; none for a file that is missing or cannot be read.
     *
     * @return list<InstalledExtension>
     */
    public function installed(): array
    {
        $path = base_path(self::FILE);

        // A journal without extensions has no file, so this is no fault to show anybody.
        if (! $this->files->exists($path)) {
            return [];
        }

        try {
            $listed = $this->files->json($path, JSON_THROW_ON_ERROR);
            $entries = $listed['extensions'] ?? null;

            if (! is_array($entries)) {
                throw UnreadableExtensionList::noList();
            }

            return array_values(array_map($this->judged(...), array_map($this->extensionOf(...), $entries)));
        } catch (Throwable $unreadable) {
            $this->warn(__('core.engine.extensions.list.installed.warn'), ['exception' => $unreadable]);

            return [];
        }
    }

    /**
     * The entry of the installed package.
     *
     * @param  string  $package
     * @return Option<InstalledExtension>
     */
    public function installedAs(string $package): Option
    {
        return Option::fromValue(array_find(
            $this->installed(),
            static fn (InstalledExtension $entry): bool => $entry->package === $package,
        ));
    }

    /**
     * The classes of the domains of the installed package; none for a package the journal does not hold.
     *
     * @param  string  $package
     * @return list<string>
     */
    public function domainsOfPackage(string $package): array
    {
        return $this->installedAs($package)
            ->map(static fn (InstalledExtension $entry): array => $entry->domains)
            ->getOrElse([]);
    }

    /**
     * Whether the journal holds the package.
     */
    public function holds(string $package): bool
    {
        return $this->installedAs($package)->isDefined();
    }

    /**
     * Writes the warning once the app has booted, as the log of the journal sends its lines as jobs.
     *
     * @param  string  $warning
     * @param  array<string, mixed>  $context
     */
    private function warn(string $warning, array $context = []): void
    {
        $this->app->booted(fn () => $this->log->warning($warning, [
            ...$context,
            RecordSystemLogEntryData::COULD_NOT_WORK => true,
        ]));
    }

    /**
     * The extension of an entry, which has to be written as one.
     */
    private function extensionOf(mixed $entry): InstalledExtension
    {
        $unreadable = UnreadableExtensionList::entry();

        $fields = is_array($entry) ? $entry : [];

        return InstalledExtension::of($fields)->getOrThrow($unreadable);
    }

    /**
     * The extension, left out when its trial found it does not fit.
     */
    private function judged(InstalledExtension $extension): InstalledExtension
    {
        return $this->verdicts->faultOf($extension->package, $extension->commit)
            ->map($extension->leftOutFor(...))
            ->getOrElse($extension);
    }

    /**
     * Whether the build took the extension and nothing switched it off.
     */
    private function takesPart(InstalledExtension $extension): bool
    {
        return $extension->leftOut->isEmpty() && ! $this->isSwitchedOff($extension->package);
    }
}
