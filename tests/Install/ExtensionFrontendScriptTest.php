<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Checks the isolated dependencies used for extension frontend tests.
 */
#[TestSubject('tests/bin/extension-frontend.sh')]
final class ExtensionFrontendScriptTest extends EngineTestCase
{
    public function test_missing_native_dependencies_are_installed_once_in_the_container_volume(): void
    {
        $folder = $this->folder();

        $this->program($folder, 'mountpoint', 'exit 0');
        $this->program($folder, 'node', '[ -f node_modules/native ]');
        $this->program($folder, 'npm', 'printf "install\\n" >> calls; touch node_modules/native');
        $this->program($folder, 'vp', 'exit 0', 'node_modules/.bin');

        $this->assertTrue($this->runFrontend($folder, '1'));
        $this->assertTrue($this->runFrontend($folder, '1'));
        $this->assertSame("install\n", File::get("{$folder}/calls"));
    }

    public function test_a_missing_vite_program_also_installs_the_dependencies(): void
    {
        $folder = $this->folder();

        $this->program($folder, 'mountpoint', 'exit 0');
        $this->program($folder, 'node', 'exit 0');
        $this->program($folder, 'npm', 'printf "install\\n" >> calls; touch node_modules/native');
        $this->program($folder, 'vp', '[ "$1" != --version ] || [ -f node_modules/native ]', 'node_modules/.bin');

        $this->assertTrue($this->runFrontend($folder, '1'));
        $this->assertSame("install\n", File::get("{$folder}/calls"));
    }

    public function test_it_never_installs_into_a_folder_without_the_container_volume(): void
    {
        $folder = $this->folder();

        $this->program($folder, 'mountpoint', 'exit 1');
        $this->program($folder, 'node', 'exit 1');
        $this->program($folder, 'npm', 'touch calls');
        $this->program($folder, 'vp', 'exit 1', 'node_modules/.bin');

        $this->assertFalse($this->runFrontend($folder, '1'));
        $this->assertFileDoesNotExist("{$folder}/calls");
    }

    public function test_it_does_not_install_without_the_container_volume_setting(): void
    {
        $folder = $this->folder();

        $this->program($folder, 'mountpoint', 'exit 0');
        $this->program($folder, 'node', 'exit 1');
        $this->program($folder, 'npm', 'touch calls');
        $this->program($folder, 'vp', 'exit 1', 'node_modules/.bin');

        $this->assertFalse($this->runFrontend($folder, ''));
        $this->assertFileDoesNotExist("{$folder}/calls");
    }

    /**
     * Makes a temporary checkout for the script.
     */
    private function folder(): string
    {
        $folder = storage_path('framework/testing/frontend-'.Str::random(8));

        File::ensureDirectoryExists("{$folder}/bin");
        File::ensureDirectoryExists("{$folder}/node_modules/.bin");

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        return $folder;
    }

    /**
     * Places a stand-in program in the temporary checkout.
     */
    private function program(string $folder, string $name, string $body, string $path = 'bin'): void
    {
        $file = "{$folder}/{$path}/{$name}";

        File::put($file, "#!/bin/sh\n{$body}\n");

        File::chmod($file, 0755);
    }

    /**
     * Runs the frontend script in the temporary checkout.
     */
    private function runFrontend(string $folder, string $isolated): bool
    {
        return Process::path($folder)->env([
            'PATH' => "{$folder}/bin:".getenv('PATH'),
            'JOURNAL_CONTAINER_NODE_MODULES' => $isolated,
        ])->run(['sh', base_path('tests/bin/extension-frontend.sh')])->successful();
    }
}
