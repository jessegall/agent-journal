<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Where a driver reads the instructions and skills of a session, over one start of its chat after another.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/session-folder.sh')]
final class SessionFolderScriptTest extends EngineTestCase
{
    public function test_a_session_keeps_one_path_until_no_chat_carries_it(): void
    {
        $folder = sys_get_temp_dir().'/session-folder-'.Str::random(8);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        $script = base_path('tests/Fixtures/Terminals/session-folder.sh');
        $result = Process::run(['sh', $script, $folder, base_path()]);

        $this->assertSame(
            [
                'run1: session-folders/run1/CLAUDE.md',
                'Rule one.',
                'run2: session-folders/run1/CLAUDE.md',
                'Rule one.',
                'run3: session-folders/run1/CLAUDE.md',
                'Rule two.',
                'run4: session-folders/run4/CLAUDE.md',
                'Rule two.',
                'run1',
                'run4',
                'run3 reads it',
                'run1',
                'run4',
                'run4',
                'Rule two.',
                'run6',
                'Tidy up',
                'skill gone',
                'run4',
                'run6',
                'build',
                'own',
            ],
            explode("\n", trim($result->output())),
            $result->errorOutput(),
        );

        $this->assertSame('', $result->errorOutput());
    }
}
