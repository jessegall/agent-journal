<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Support;

use Domain\Demos\Support\DemoSources;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DemoSources::class)]
final class DemoSourcesTest extends EngineTestCase
{
    public function test_hidden_and_version_folders_count_as_much_as_the_export_counted(): void
    {
        $folder = sys_get_temp_dir().'/demo-sources-'.Str::random(8);
        $copy = "{$folder}/sources/".DemoSources::nameOf('project', 'commit');

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($folder));

        File::ensureDirectoryExists("{$folder}/work/CVS");
        File::ensureDirectoryExists("{$folder}/work/.hidden/deep");
        File::ensureDirectoryExists($copy);
        File::put("{$folder}/work/CVS/large", str_repeat('a', 9000));
        File::put("{$folder}/work/.hidden/deep/small", 'a');

        $git = 'git -c user.name=Test -c user.email=test@localhost';
        $this->assertSame(0, Process::path("{$folder}/work")
            ->run(['sh', '-c', "git init -q . && git add -A && {$git} commit -qm work"])->exitCode());

        $exported = Process::env([
            'MODE' => 'export-commit',
            'STORE' => "{$folder}/work",
            'COMMIT' => trim(Process::path("{$folder}/work")->run(['git', 'rev-parse', 'HEAD'])->output()),
            'OUT' => $copy,
            'COMMIT_FILES_LIMIT' => '100',
            'COMMIT_BYTES_LIMIT' => '100000',
        ])->run(['sh', base_path('domain/Projects/resources/file-transfer/transfer.sh')]);

        config(['demos.sources_folder' => "{$folder}/sources"]);

        $bytes = app(DemoSources::class)->bytesOf('project', 'commit');

        $this->assertSame('exported 28672', trim($exported->output()));
        $this->assertSame(28672, $bytes);
    }
}
