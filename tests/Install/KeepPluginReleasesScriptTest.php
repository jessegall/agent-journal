<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\Drivers\RunsAgentScripts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The copy of the releases of plugins that an update makes before it replaces the app that holds them.
 */
#[TestSubject('scripts/lib/keep-plugin-releases.sh')]
final class KeepPluginReleasesScriptTest extends EngineTestCase
{
    use RunsAgentScripts;

    public function test_the_releases_are_copied_and_one_the_volume_holds_stays_as_it_is(): void
    {
        $folder = $this->scriptFolder();
        File::ensureDirectoryExists("{$folder}/kept/aaa");
        File::ensureDirectoryExists("{$folder}/kept/bbb");
        File::ensureDirectoryExists("{$folder}/kept/staging/half");
        File::ensureDirectoryExists("{$folder}/volume/bbb");
        File::put("{$folder}/kept/aaa/plugin.json", 'approved');
        File::put("{$folder}/kept/bbb/plugin.json", 'other');
        File::put("{$folder}/volume/bbb/plugin.json", 'first');

        $run = Process::run([
            'sh', base_path('scripts/lib/keep-plugin-releases.sh'), "{$folder}/kept", "{$folder}/volume",
        ]);

        $this->assertTrue($run->successful(), $run->errorOutput());
        $this->assertSame('approved', File::get("{$folder}/volume/aaa/plugin.json"));
        $this->assertSame('first', File::get("{$folder}/volume/bbb/plugin.json"));
        $this->assertDirectoryDoesNotExist("{$folder}/volume/staging");
    }

    public function test_an_app_without_releases_copies_nothing(): void
    {
        $folder = $this->scriptFolder();

        $run = Process::run([
            'sh', base_path('scripts/lib/keep-plugin-releases.sh'), "{$folder}/kept", "{$folder}/volume",
        ]);

        $this->assertTrue($run->successful(), $run->errorOutput());
        $this->assertDirectoryDoesNotExist("{$folder}/volume");
    }
}
