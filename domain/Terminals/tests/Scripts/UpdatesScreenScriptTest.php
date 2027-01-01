<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What each answer of the question that a chat's Update button brings keeps on the machine.
 */
#[TestSubject('domain/Terminals/resources/terminal/updates-screen.sh')]
final class UpdatesScreenScriptTest extends EngineTestCase
{
    #[TestWith([0, 'update-once'])]
    #[TestWith([1, 'update-refused'])]
    public function test_update_and_not_now_are_kept_for_those_files_and_the_setting_stays(int $status, string $kept): void
    {
        $folder = sys_get_temp_dir().'/updates-screen-'.Str::random(8);
        $digest = str_repeat('a', 64);

        File::ensureDirectoryExists($folder);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($folder));

        File::put("{$folder}/functions.sh", Str::beforeLast(
            File::get(base_path('domain/Terminals/resources/terminal/updates-screen.sh')),
            'main "$@"',
        ));

        $script = '. "$RELEASE/domain/Terminals/resources/terminal/lib/journal-updates.sh"; '
            .'run_screen() { return "$STATUS"; }; ask_for_offer https://journal.test "$DIGEST" "$1" "$1/values"';

        File::put("{$folder}/run.sh", str_replace('. "$JOURNAL_BUNDLE/', ': "$JOURNAL_BUNDLE/', File::get("{$folder}/functions.sh"))
            ."\n{$script}\n");

        Process::env([
            'RELEASE' => base_path(),
            'STATUS' => (string) $status,
            'DIGEST' => $digest,
            'XDG_DATA_HOME' => "{$folder}/data",
        ])->run(['sh', "{$folder}/run.sh", $folder])->throw();

        $this->assertSame("{$digest}\n", File::get("{$folder}/{$kept}"));
        $this->assertFileExists("{$folder}/update-answered");
        $this->assertDirectoryDoesNotExist("{$folder}/data");
    }
}
