<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Drivers\Contracts\ToolIndex;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Dto\StagedPackage;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Throwable;

/**
 * Stages the exact files of a plugin from the included list, a folder in the imports folder or one commit of a Git
 * repository the same way: only the manifest and the files it names are copied, each a plain file, and the copy is
 * kept under its digest once it is checked. Nothing of the package runs.
 */
final readonly class PackageStager
{
    /**
     * The shape of an imported folder's name.
     */
    public const string FOLDER_NAME = '/^[a-z0-9][a-z0-9._-]{0,119}$/';

    public function __construct(
        private Filesystem $disk,
        private PluginReleaseDisk $releases,
        private GitPackageFetcher $git,
        private IncludedPlugins $included,
        private ToolIndex $tools,
        #[Config('plugins.imports_folder')]
        private string $importsFolder,
    ) {}

    /**
     * The checked package in its temporary folder until the release is accepted.
     */
    public function stage(StagePluginReleaseData $source): StagedPackage
    {
        $staging = $this->releases->newStagingFolder();

        try {
            $filled = $this->fill($source, $staging);

            $package = PluginPackage::of($staging, $this->disk);

            $this->assertNewNames($package->manifest->tools);

            return new StagedPackage($package, $filled);
        } catch (Throwable $failure) {
            $this->releases->forget($staging);

            throw $failure;
        }
    }

    /**
     * Copies the files of the source into the staging folder, and gives the source at the commit that was copied.
     */
    private function fill(StagePluginReleaseData $source, string $staging): StagePluginReleaseData
    {
        if ($source->source->is(PluginSourceType::Git)) {
            return $source->atCommit($this->git->fetchInto($source, $staging));
        }

        if ($source->source->is(PluginSourceType::Shipped)) {
            return $this->fillIncluded($source, $staging);
        }

        $this->copy($this->importedFolderOf($source->location), $staging);

        return $source;
    }

    /**
     * Copies the commit the list of included plugins names for the plugin, and gives the source with it; refused when the
     * list names no such plugin, or the commit holds another one.
     */
    private function fillIncluded(StagePluginReleaseData $source, string $staging): StagePluginReleaseData
    {
        $entry = $this->included->entryOf($source->location)
            ->getOrThrow(PluginRefused::unknownPackage($source->location));

        $commit = $this->git->fetchInto($entry->source(), $staging);

        if (PluginPackage::of($staging, $this->disk)->manifest->key !== $source->location) {
            throw PluginRefused::unknownPackage($source->location);
        }

        return StagePluginReleaseData::new($source->source, $source->location, $entry->revision, $commit);
    }

    /**
     * The folder of the name in the imports folder; refused for a name that could lead elsewhere, or a link.
     */
    private function importedFolderOf(string $name): string
    {
        $folder = "{$this->importsFolder}/{$name}";

        if (! $this->isImported($name, $folder)) {
            throw PluginRefused::folderRefused($name);
        }

        return $folder;
    }

    /**
     * Whether the name is that of a folder among the imports.
     */
    private function isImported(string $name, string $folder): bool
    {
        return preg_match(self::FOLDER_NAME, $name) === 1 && $this->disk->exists($folder)
            && $this->disk->type($folder) === 'dir';
    }

    /**
     * Copies the manifest of the folder and each file it names, within the limits.
     */
    private function copy(string $folder, string $staging): void
    {
        $this->copyFile($folder, PluginPackage::MANIFEST, $staging);

        $manifest = PluginManifest::fromJson($this->disk->get("{$staging}/".PluginPackage::MANIFEST));

        foreach ($manifest->files as $path) {
            $this->copyFile($folder, $path, $staging);
        }
    }

    /**
     * Refuses a tool with the name of one of the journal, whose words an agent would read in its place.
     *
     * @param  list<PluginToolDescription>  $tools
     */
    private function assertNewNames(array $tools): void
    {
        foreach ($tools as $tool) {
            if ($this->tools->classNamed($tool->name)->isDefined()) {
                throw PluginRefused::invalidTool($tool->id);
            }
        }
    }

    /**
     * Copies one file of the folder; refused when it is missing, a link, no plain file, or too large.
     */
    private function copyFile(string $folder, string $path, string $staging): void
    {
        $this->assertPlainFile($folder, $path);

        if ($this->disk->size("{$folder}/{$path}") > PluginPackage::FILE_BYTES_LIMIT) {
            throw PluginRefused::tooLarge();
        }

        $this->disk->ensureDirectoryExists(dirname("{$staging}/{$path}"));

        $this->disk->copy("{$folder}/{$path}", "{$staging}/{$path}");
    }

    /**
     * Refuses a path of which a part is missing, a link or a special file, so a copy never leaves the folder.
     */
    private function assertPlainFile(string $folder, string $path): void
    {
        $parts = explode('/', $path);
        $last = array_key_last($parts);
        $current = $folder;

        foreach ($parts as $index => $part) {
            $current .= "/{$part}";
            $expected = $index === $last ? 'file' : 'dir';

            if (! $this->disk->exists($current)) {
                throw PluginRefused::missingFile($path);
            }

            if ($this->disk->type($current) !== $expected) {
                throw PluginRefused::notPlainFile($path);
            }
        }
    }
}
