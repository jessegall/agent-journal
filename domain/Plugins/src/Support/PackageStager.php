<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Mcp\Contracts\ToolIndex;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Dto\StagedPackage;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * Stages the exact files of a plugin from a shipped package, a folder in the imports folder or one commit of a Git
 * repository the same way: only the manifest and the files it names are copied, each a plain file, and the copy is
 * kept under its digest once it is checked. Nothing of the package runs.
 */
final readonly class PackageStager
{
    /**
     * The shape of a shipped package's key or an imported folder's name.
     */
    public const string FOLDER_NAME = '/^[a-z0-9][a-z0-9._-]{0,119}$/';

    public function __construct(
        private Filesystem $disk,
        private PluginReleaseDisk $releases,
        private GitPackageFetcher $git,
        private ShippedPackages $shipped,
        private ToolIndex $tools,
        #[Config('plugins.imports_folder')]
        private string $importsFolder,
    ) {}

    /**
     * The checked package of the source, kept in the folder of its digest.
     */
    public function stage(StagePluginReleaseData $source): StagedPackage
    {
        $staging = $this->releases->newStagingFolder();

        try {
            $filled = $this->fill($source, $staging);

            $staged = PluginPackage::of($staging, $this->disk);
            $kept = $this->releases->keep($staging, $staged->digest($this->disk));
        } finally {
            $this->releases->forget($staging);
        }

        return new StagedPackage(PluginPackage::of($kept, $this->disk), $filled);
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
            $folder = $this->shipped->folderOf($source->location);
        } else {
            $folder = $this->importedFolderOf($source->location);
        }

        $this->copy($folder, $staging);

        return $source;
    }

    /**
     * The folder of the name in the imports folder; refused for a name that could lead elsewhere, or a link.
     */
    private function importedFolderOf(string $name): string
    {
        $folder = "{$this->importsFolder}/{$name}";

        $isImported = preg_match(self::FOLDER_NAME, $name) === 1 && $this->disk->exists($folder)
            && $this->disk->type($folder) === 'dir';

        if (! $isImported) {
            throw PluginRefused::folderRefused($name);
        }

        return $folder;
    }

    /**
     * Copies the manifest of the folder and each file it names, within the limits.
     */
    private function copy(string $folder, string $staging): void
    {
        $this->copyFile($folder, PluginPackage::MANIFEST, $staging);

        $manifest = PluginManifest::fromJson($this->disk->get("{$staging}/".PluginPackage::MANIFEST));

        $this->assertNewNames($manifest->tools);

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
