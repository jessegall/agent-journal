<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The start screen that stopped answering while the user looks at it, and a key of it pressed before it is drawn again.
 */
#[TestSubject('domain/Terminals/resources/terminal/screen-offline.jq')]
final class OfflineStartScreenScriptTest extends EngineTestCase
{
    /**
     * The files of the bundle the steps read, by their place in it.
     */
    private const array BUNDLE = [
        'screen-fill.jq' => 'resources/terminal/screen-fill.jq',
        'screen-offline.jq' => 'domain/Terminals/resources/terminal/screen-offline.jq',
        'offline/journal-offline.json' => 'domain/Terminals/resources/terminal/offline/journal-offline.json',
    ];

    private const string PRESS_SESSIONS = <<<'SHELL'
        . "$1/lib/live-screen.sh"
        . "$1/lib/screen-requests.sh"
        . "$1/lib/start-screen.sh"
        load_driver() { printf '%s' "$1" > "$START_FOLDER/asked"; return 1; }
        START_FOLDER=$2
        replace_with_offline_screen "$2"
        action_resume_session || :
        SHELL;

    public function test_the_sessions_key_still_reads_the_driver_once_the_offline_screen_took_its_place(): void
    {
        $folder = sys_get_temp_dir().'/offline-start-'.Str::random(8);
        $bundle = "{$folder}/bundle";

        File::ensureDirectoryExists("{$bundle}/offline");

        foreach (self::BUNDLE as $place => $source) {
            File::copy(base_path($source), "{$bundle}/{$place}");
        }

        File::put("{$folder}/good.json", '{"key":"start","sections":[],"values":{"driver":"claude"}}');

        $run = Process::env([
            'JOURNAL_BUNDLE' => $bundle,
            'JOURNAL_SERVER_FOLDER' => "{$folder}/journal.test",
            'JOURNAL_PROJECT_ROOT' => $folder,
        ])->run(['sh', '-c', self::PRESS_SESSIONS, 'sh', base_path('domain/Terminals/resources/terminal'), $folder]);

        $this->assertSame('', $run->errorOutput());
        $this->assertSame('claude', File::get("{$folder}/asked"));

        File::deleteDirectory($folder);
    }
}
