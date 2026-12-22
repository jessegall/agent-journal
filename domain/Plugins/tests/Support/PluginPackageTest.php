<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\PluginPackage;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PluginPackage::class)]
final class PluginPackageTest extends EngineTestCase
{
    public function test_a_whole_package_is_read_and_another_copy_has_another_digest(): void
    {
        $folder = $this->packageWith(['skills/commandments.md', 'rules/rules.json'], ['project.read']);
        $disk = new Filesystem();

        $package = PluginPackage::of($folder, $disk);
        $digest = $package->digest($disk);

        file_put_contents("{$folder}/rules/rules.json", '{"changed": true}');

        $this->assertSame(['skills/commandments.md', 'rules/rules.json'], $package->files);
        $this->assertStringStartsWith('sha256:', $digest);
        $this->assertNotSame($digest, $package->digest($disk));
    }

    public function test_a_path_outside_the_folder_a_file_named_twice_a_missing_file_or_an_unknown_permission_is_refused(): void
    {
        $disk = new Filesystem();
        $packages = [
            $this->packageWith(['../outside.md'], []),
            $this->packageWith(['/etc/passwd'], []),
            $this->packageWith(['skills/.hidden'], []),
            $this->packageWith(['skills/a.md', 'Skills/A.md'], []),
            $this->packageWith(['skills/absent.md'], [], ['skills/absent.md']),
            $this->packageWith(['skills/a.md'], ['journal.everything']),
        ];

        foreach ($packages as $folder) {
            $this->assertThrows(static fn () => PluginPackage::of($folder, $disk), PluginRefused::class);
        }
    }

    /**
     * A folder with a manifest naming the files and permissions, and every named file there but those left out.
     *
     * @param  list<string>  $files
     * @param  list<string>  $permissions
     * @param  list<string>  $leftOut
     */
    private function packageWith(array $files, array $permissions, array $leftOut = []): string
    {
        $folder = sys_get_temp_dir().'/plugin-'.Str::random(8);
        $disk = new Filesystem();

        $disk->ensureDirectoryExists($folder);
        $disk->put("{$folder}/manifest.json", (string) json_encode(['files' => $files, 'permissions' => $permissions]));

        foreach (array_diff($files, $leftOut) as $path) {
            if (str_starts_with($path, '/') || str_contains($path, '..') || str_contains($path, '/.')) {
                continue;
            }

            $disk->ensureDirectoryExists(dirname("{$folder}/{$path}"));
            $disk->put("{$folder}/{$path}", "contents of {$path}");
        }

        return $folder;
    }
}
