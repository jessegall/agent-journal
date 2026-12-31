<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('resources/terminal/lib/menu.sh')]
final class MenuScriptTest extends EngineTestCase
{
    #[TestWith([''], 'newer jq')]
    #[TestWith(['/opt/jq-1.6'], 'jq 1.6')]
    public function test_only_values_that_say_so_finish_the_work_of_a_screen(string $folder): void
    {
        $values = tempnam(sys_get_temp_dir(), 'values');
        $environment = ['JOURNAL_BUNDLE' => resource_path('terminal')];

        if ($folder !== '') {
            $this->assertSame('jq-1.6', trim(Process::run(["{$folder}/jq", '--version'])->output()));
            $environment['PATH'] = "{$folder}:".getenv('PATH');
        }

        $finishes = static fn (): bool => Process::env($environment)
            ->run(['sh', '-c', '. "$JOURNAL_BUNDLE/lib/menu.sh"; is_work_finished "$1"', 'sh', $values])
            ->successful();

        File::put($values, '');
        $this->assertFalse($finishes());

        File::put($values, '{"finished":"no"}');
        $this->assertFalse($finishes());

        File::put($values, '{"finished":"yes"}');
        $this->assertTrue($finishes());

        File::delete($values);
    }

    public function test_a_file_somebody_else_planted_removes_nothing(): void
    {
        $home = sys_get_temp_dir().'/menu-'.Str::random(8);
        $kept = "{$home}/kept";

        File::ensureDirectoryExists($kept);
        File::put("{$kept}/work", 'mine');

        $steps = '. "$JOURNAL_BUNDLE/lib/menu.sh"; printf "999999\\n%s\\n" "$1" > "$TMPDIR/journal-spinner.$$"; '
            .'stop_spinner; printf "999999\\n%s\\n" "$1" > "$(print_spinner_file)"; stop_spinner';

        $run = Process::env(['TMPDIR' => $home, 'JOURNAL_BUNDLE' => resource_path('terminal')])
            ->run(['sh', '-c', $steps, 'sh', $kept]);

        $this->assertSame('', $run->errorOutput());
        $this->assertFileExists("{$kept}/work");

        File::deleteDirectory($home);
    }

    public function test_the_files_of_the_screens_stand_in_a_folder_of_this_user_alone(): void
    {
        $home = sys_get_temp_dir().'/menu-'.Str::random(8);
        $elsewhere = "{$home}/elsewhere";

        File::ensureDirectoryExists($elsewhere);

        $steps = 'set -eu; ln -s "$1" "$TMPDIR/journal-menu-$(id -u)"; . "$JOURNAL_BUNDLE/lib/menu.sh"; print_held_file';

        $run = Process::env(['TMPDIR' => $home, 'JOURNAL_BUNDLE' => resource_path('terminal')])
            ->run(['sh', '-c', $steps, 'sh', $elsewhere]);
        $folder = dirname(trim($run->output()));

        $this->assertStringStartsWith("{$home}/journal-menu.", $folder);
        $this->assertSame(0700, fileperms($folder) & 0777);

        File::deleteDirectory($home);
    }

    public function test_a_script_that_stops_at_a_fault_loads_the_screens_again(): void
    {
        $home = sys_get_temp_dir().'/menu-'.Str::random(8);

        File::ensureDirectoryExists($home);

        $steps = 'set -eu; . "$JOURNAL_BUNDLE/lib/menu.sh"; unset JOURNAL_MENU_FOLDER; '
            .'. "$JOURNAL_BUNDLE/lib/menu.sh"; echo loaded';

        $run = Process::env(['TMPDIR' => $home, 'JOURNAL_BUNDLE' => resource_path('terminal')])
            ->run(['sh', '-c', $steps]);

        $this->assertSame("loaded\n", $run->output(), $run->errorOutput());

        File::deleteDirectory($home);
    }
}
