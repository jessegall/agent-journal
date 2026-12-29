<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Dto\InstalledExtension;
use Composer\Autoload\ClassLoader;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The extensions this version of the journal was built with, as extensions/installed.json names them. It is read before
 * the other providers register, so with nothing but the file system and the log.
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
        private Filesystem $files,
        private LoggerInterface $log,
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
     * Gives their classes to the loader, and their domains and data folders to the config.
     */
    public function register(ClassLoader $loader, Repository $config): void
    {
        foreach ($this->active() as $extension) {
            $folder = $extension->sourceFolder();

            if (! $this->files->isDirectory($folder)) {
                $this->log->warning("The extension {$extension->package} is listed, but its files are not here.");

                continue;
            }

            $loader->addPsr4($extension->namespace(), $folder);

            $config->push('journal.domains', $extension->domain);
            $config->push('data.structure_caching.directories', $folder);
        }
    }

    /**
     * Every extension the file names; none for a file that is missing or cannot be read.
     *
     * @return list<InstalledExtension>
     */
    private function installed(): array
    {
        $path = base_path(self::FILE);

        // A journal without extensions has no file, so this is no fault to show anybody.
        if (! $this->files->exists($path)) {
            $this->log->debug('No extensions are installed.');

            return [];
        }

        try {
            $listed = $this->files->json($path, JSON_THROW_ON_ERROR);
            $entries = $listed['extensions'] ?? null;

            if (! is_array($entries)) {
                throw UnreadableExtensionList::noList();
            }

            return array_values(array_map($this->extensionOf(...), $entries));
        } catch (Throwable $unreadable) {
            $this->log->warning('The list of extensions cannot be read, so none is used.', ['reason' => $unreadable]);

            return [];
        }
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
     * Whether the build took the extension and nothing switched it off.
     */
    private function takesPart(InstalledExtension $extension): bool
    {
        $off = array_map(trim(...), explode(',', $this->switchedOff));

        return $extension->leftOut->isEmpty()
            && ! in_array(self::EVERY_EXTENSION, $off, true)
            && ! in_array($extension->package, $off, true);
    }
}
