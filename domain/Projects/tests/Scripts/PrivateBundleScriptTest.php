<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Projects/resources/file-transfer/lib/private-bundle.sh')]
final class PrivateBundleScriptTest extends EngineTestCase
{
    public function test_the_ignored_file_chosen_by_the_user_arrives_apart_from_git(): void
    {
        $folder = sys_get_temp_dir().'/private-bundle-'.Str::random(8);
        File::ensureDirectoryExists($folder);
        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        $result = Process::path($folder)->run([
            'sh',
            base_path('domain/Projects/tests/Support/scripts/branch-bundle.sh'),
            base_path('domain/Projects/resources/file-transfer'),
            'private_files',
        ]);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertSame("chosen\n", File::get($folder.'/machine/.env'));
        $this->assertFileDoesNotExist($folder.'/machine/.other');
        $this->assertFileDoesNotExist($folder.'/tracked.bundle');
    }
}
