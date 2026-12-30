<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\PluginPackage;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PluginPackage::class)]
final class PluginPackageTest extends EngineTestCase
{
    public function test_a_whole_package_is_read_and_another_copy_has_another_digest(): void
    {
        $folder = $this->packageWith(['skills/commandments.md', 'rules/rules.json'], ['project.read']);
        $disk = new Filesystem();

        $package = PluginPackage::of($folder, $disk);
        $digest = $package->digest($disk);

        file_put_contents("{$folder}/rules/rules.json", '{"changed": true}');

        $this->assertSame(['skills/commandments.md', 'rules/rules.json'], $package->manifest->files);
        $this->assertStringStartsWith('sha256:', $digest);
        $this->assertNotSame($digest, $package->digest($disk));
    }

    public function test_an_image_to_check_with_needs_its_digest_and_its_permission_and_reads_every_file_by_default(): void
    {
        $image = 'example/checker@sha256:'.str_repeat('a1', 32);

        $folder = $this->packageWith(['skills/a.md'], ['checks.run-image'], [], ['checker' => [
            'image' => $image,
            'command' => ['check', '{project}'],
        ]]);

        $manifest = PluginPackage::of($folder, new Filesystem())->manifest;

        $this->assertSame($image, $manifest->checkImageName()->get());
        $this->assertSame(['checker'], $manifest->checkIds());
        $this->assertTrue($manifest->filesToCheck('checker')->holds('docs/a.md'));
    }

    public function test_an_unsafe_path_a_double_or_missing_file_an_unknown_permission_or_field_is_refused(): void
    {
        $disk = new Filesystem();
        $digest = str_repeat('a1', 32);

        $packages = [
            $this->packageWith(['../outside.md'], []),
            $this->packageWith(['/etc/passwd'], []),
            $this->packageWith(['skills/.hidden'], []),
            $this->packageWith(['skills/a.md', 'Skills/A.md'], []),
            $this->packageWith(['skills/absent.md'], [], ['skills/absent.md']),
            $this->packageWith(['skills/a.md'], ['journal.everything']),
            $this->packageWith(['skills/a.md'], [], [], ['permissions' => [7]]),
            $this->packageWith(['skills/a.md'], [], [], ['install' => 'curl example | sh']),
            $this->packageWith(['skills/a.md'], [], [], ['key' => '../escape']),
            $this->packageWith(['skills/a.md'], [], [], ['version' => '']),
            ...array_map($this->packageWithChecker(...), [
                ['files' => ['**/*.php']],
                [
                    'key' => 'example',
                    'files' => [],
                ],
                [
                    'key' => 'example',
                    'files' => ['../*.php'],
                ],
                [
                    'key' => 'example',
                    'files' => ['**/*.php'],
                    'settings' => '../config.json',
                ],
                [
                    'key' => 'example',
                    'files' => ['**/*.php'],
                    'settings' => '.git/config',
                ],
                [
                    'key' => 'example',
                    'files' => ['**/*.php'],
                    'rules' => 'rules/rules.json',
                ],
                [
                    'image' => "example/checker@sha256:{$digest}",
                    'command' => ['check', '{project}'],
                ],
            ]),
            $this->packageWith(['skills/a.md'], ['checks.run-image']),
            $this->packageWith(['skills/a.md'], ['checks.run-image'], [], ['checker' => [
                'image' => 'example/checker:latest',
                'command' => ['check', '{project}'],
            ]]),
        ];

        foreach ($packages as $folder) {
            $this->assertThrows(static fn () => PluginPackage::of($folder, $disk), PluginRefused::class);
        }
    }

    /**
     * A folder with a package that declares the checker.
     *
     * @param  array<string, mixed>  $checker
     * @return string
     */
    private function packageWithChecker(array $checker): string
    {
        return $this->packageWith(['skills/a.md'], [], [], ['checker' => $checker]);
    }

    /**
     * A folder with a manifest naming the files and permissions, and every named file there but those left out.
     *
     * @param  list<string>  $files
     * @param  list<string>  $permissions
     * @param  list<string>  $leftOut
     * @param  array<string, mixed>  $fields  more fields of the manifest
     * @return string
     */
    private function packageWith(array $files, array $permissions, array $leftOut = [], array $fields = []): string
    {
        $folder = sys_get_temp_dir().'/plugin-'.Str::random(8);
        $disk = new Filesystem();

        $manifest = [
            'key' => 'example',
            'version' => '1.0.0',
            'files' => $files,
            'permissions' => $permissions,
        ];

        $disk->ensureDirectoryExists($folder);

        $disk->put("{$folder}/manifest.json", (string) json_encode([...$manifest, ...$fields]));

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
