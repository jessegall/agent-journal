<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Plugins/resources/kept/folders.sh')]
final class SnapshotVolumeScriptTest extends EngineTestCase
{
    public function test_the_named_snapshots_go_and_nothing_outside_them_does(): void
    {
        $root = sys_get_temp_dir().'/kept-'.Str::random(8);
        $kept = strtolower((string) Str::ulid());
        $gone = strtolower((string) Str::ulid());

        File::ensureDirectoryExists("{$root}/snapshots/{$kept}");
        File::ensureDirectoryExists("{$root}/snapshots/{$gone}/src");
        File::ensureDirectoryExists("{$root}/outside");
        File::put("{$root}/snapshots/{$gone}/src/one.php", 'one');
        File::chmod("{$root}/snapshots/{$gone}/src", 0555);

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($root));

        $result = Process::env(['SNAPSHOTS' => "{$root}/snapshots", 'REMOVE' => "{$gone}\n../outside"])
            ->run(['sh', base_path('domain/Plugins/resources/kept/folders.sh')])
            ->throw();

        $this->assertSame("{$kept}\n", $result->output());
        $this->assertDirectoryExists("{$root}/outside");
    }
}
