<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What a new run finds in the folder of its chat: the session it goes on in, its temporary files, the skills of the project
 * and no sign-in once it ended.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/link-files.sh')]
final class ChatFolderScriptTest extends EngineTestCase
{
    public function test_a_run_that_goes_on_shares_the_files_of_the_last_one_and_leaves_no_sign_in(): void
    {
        $folder = sys_get_temp_dir().'/chat-folder-'.Str::random(8);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        $script = base_path('tests/Fixtures/Terminals/chat-folder.sh');
        $result = Process::run(['sh', $script, $folder, base_path()]);

        $this->assertSame(
            [
                'session 1',
                'result',
                'one transcript',
                'session-3',
                'run4',
                'run4',
                'in use',
                '/before',
                'kept',
                '.local/share/journal/tmp/28s25ysnqt',
                'server/claude-plugins',
                'Tidy up',
                'Of the project',
                'Of the journal',
                'no sign-in left',
            ],
            explode("\n", trim($result->output())),
            $result->errorOutput(),
        );
    }
}
