<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Support\PluginPackage;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Storage\TestStorage;

/**
 * Stages the line counter, a plugin made up for the tests, as a release in a test whose actor owns the journal, or prints
 * it as a Git container prints the files of a commit.
 */
trait StagesPluginReleases
{
    /**
     * The folder of the folders a plugin is imported from, and in it that of the line counter.
     */
    private const string IMPORTS_FOLDER = 'domain/Plugins/tests/Fixtures/imports';

    private const string FIXTURE_FOLDER = self::IMPORTS_FOLDER.'/line-counter';

    /**
     * The staged release of the line counter.
     */
    private function stageLineCounter(): PluginReleaseResource
    {
        $imports = config('plugins.imports_folder');

        config(['plugins.imports_folder' => base_path(self::IMPORTS_FOLDER)]);

        $data = StagePluginReleaseData::new(PluginSourceType::Folder, 'line-counter');
        $release = $this->dispatch(new StagePluginReleaseCommand($data));

        config(['plugins.imports_folder' => $imports]);

        return $release;
    }

    /**
     * The staged release of the line counter as it was made before plugins brought an image: it names its scanner only.
     */
    private function stageWithoutImage(): PluginReleaseResource
    {
        $imports = config('plugins.imports_folder');
        $folder = TestStorage::temporaryFile('imports', 'folder');
        $disk = new Filesystem();

        $disk->copyDirectory(base_path(self::FIXTURE_FOLDER), base_path("{$folder}/line-counter"));

        $file = base_path("{$folder}/line-counter/".PluginPackage::MANIFEST);
        $manifest = json_decode((string) $disk->get($file), true);

        $manifest['checker'] = [
            'key' => 'line-counter',
            'files' => ['**'],
        ];

        $manifest['permissions'] = array_values(array_diff($manifest['permissions'], ['checks.run-image']));

        $disk->put($file, (string) json_encode($manifest));

        config(['plugins.imports_folder' => base_path($folder)]);

        $data = StagePluginReleaseData::new(PluginSourceType::Folder, 'line-counter');
        $release = $this->dispatch(new StagePluginReleaseCommand($data));

        config(['plugins.imports_folder' => $imports]);

        return $release;
    }

    /**
     * The lines the Git container prints for the line counter's manifest and files, before its result.
     */
    private function printedLineCounter(): string
    {
        $disk = new Filesystem();
        $folder = base_path(self::FIXTURE_FOLDER);
        $package = PluginPackage::of($folder, $disk);
        $printed = "commit\t0123456789abcdef0123456789abcdef01234567\n";

        foreach ([PluginPackage::MANIFEST, ...$package->manifest->files] as $path) {
            $bytes = base64_encode((string) $disk->get("{$folder}/{$path}"));
            $printed .= "file\t{$path}\t{$bytes}\n";
        }

        return $printed;
    }
}
