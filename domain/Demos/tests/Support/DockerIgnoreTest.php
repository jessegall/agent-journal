<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Support;

use Domain\Demos\Exceptions\DemoRefused;
use Domain\Demos\Support\DockerIgnore;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockerIgnore::class)]
final class DockerIgnoreTest extends EngineTestCase
{
    public function test_excluded_files_and_folders_leave_the_copy(): void
    {
        $folder = $this->copyWith("node_modules\n*.log\n# note\n");

        $this->app->make(DockerIgnore::class)->apply($folder);

        $this->assertFileDoesNotExist("{$folder}/node_modules/a.js");
        $this->assertFileDoesNotExist("{$folder}/debug.log");
        $this->assertFileExists("{$folder}/src/shop.js");
    }

    public function test_a_pattern_it_cannot_apply_refuses_the_file(): void
    {
        $folder = $this->copyWith("!keep.log\n");

        $this->expectException(DemoRefused::class);

        $this->app->make(DockerIgnore::class)->apply($folder);
    }

    private function copyWith(string $ignore): string
    {
        $folder = sys_get_temp_dir().'/demo-ignore-'.bin2hex(random_bytes(6));

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        foreach ([
            '.dockerignore' => $ignore,
            'node_modules/a.js' => '',
            'debug.log' => '',
            'src/shop.js' => '',
        ] as $path => $contents) {
            File::ensureDirectoryExists(dirname("{$folder}/{$path}"));

            File::put("{$folder}/{$path}", $contents);
        }

        return $folder;
    }
}
