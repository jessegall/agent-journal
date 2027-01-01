<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('scripts/lib/lock.sh')]
final class LockScriptTest extends EngineTestCase
{
    public function test_a_fresh_lock_without_a_process_is_held(): void
    {
        $folder = sys_get_temp_dir().'/journal-lock-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($folder.'/lock');

        $script = '. "$1/scripts/lib/lock.sh"; acquire_lock "$2/lock"';
        $result = Process::run(['/bin/sh', '-c', $script, 'lock', base_path(), $folder]);

        $this->assertFalse($result->successful());
        $this->assertFileDoesNotExist($folder.'/lock/pid');
        File::deleteDirectory($folder);
    }

    public function test_a_take_over_that_was_cut_off_does_not_keep_the_lock_for_good(): void
    {
        $folder = sys_get_temp_dir().'/journal-lock-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($folder.'/lock');
        File::put($folder.'/lock/pid', '999999999');
        File::ensureDirectoryExists($folder.'/lock.after-999999999');
        touch($folder.'/lock.after-999999999', time() - 180);

        $script = '. "$1/scripts/lib/lock.sh"; acquire_lock "$2/lock"';
        $result = Process::run(['/bin/sh', '-c', $script, 'lock', base_path(), $folder]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertDirectoryDoesNotExist($folder.'/lock.after-999999999');
        File::deleteDirectory($folder);
    }

    #[TestWith(['', '', true])]
    #[TestWith(['', 'its own', true])]
    #[TestWith(['', 'another', false])]
    #[TestWith(['ps() { echo "Mon Jan  1 10:00:00 2027"; }', 'Mon Jan  1 10:00:00 2027', true])]
    #[TestWith(['ps() { echo "Mon Jan  1 10:00:00 2027"; }', 'Sun Dec 31 09:00:00 2026', false])]
    #[TestWith(['ps() { echo "ps: unrecognized option: p" >&2; return 1; }', 'another', true])]
    public function test_a_lock_of_a_running_process_holds_only_for_its_start(
        string $ps,
        string $started,
        bool $isHeld,
    ): void {
        $folder = sys_get_temp_dir().'/journal-lock-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($folder.'/lock');

        // A stand-in ps is asked only where there is no process folder, as on macOS.
        $environment = $ps === '' ? [] : ['LOCK_PROCESS_FOLDER' => $folder.'/none'];
        $script = '. "$1/scripts/lib/lock.sh"; '.$ps.'
            echo "$$" > "$2/lock/pid"
            case $3 in
                "") ;;
                "its own") print_process_start "$$" > "$2/lock/started" ;;
                *) echo "$3" > "$2/lock/started" ;;
            esac
            lock_is_held "$2/lock"';

        $command = ['/bin/sh', '-c', $script, 'lock', base_path(), $folder, $started];
        $result = Process::env($environment)->run($command);

        $this->assertSame($isHeld, $result->successful(), $result->errorOutput());
        File::deleteDirectory($folder);
    }

    public function test_only_one_run_takes_over_a_dead_lock(): void
    {
        $folder = sys_get_temp_dir().'/journal-lock-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($folder.'/lock');
        File::put($folder.'/lock/pid', '999999999');

        $script = <<<'SH'
            root=$1 folder=$2
            . "$1/scripts/lib/lock.sh"
            rm() {
                /bin/sh -c '. "$1/scripts/lib/lock.sh"; acquire_lock "$2/lock"' rival "$root" "$folder"
                printf '%s\n' "$?" > "$folder/rival-result"
                command rm "$@"
            }
            acquire_lock "$2/lock" || exit 1
            printf '%s\n' "$$" > "$2/winner"
            SH;
        $result = Process::run(['/bin/sh', '-c', $script, 'lock', base_path(), $folder]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertNotSame('0', trim(File::get($folder.'/rival-result')));
        $this->assertSame(File::get($folder.'/winner'), File::get($folder.'/lock/pid'));
        File::deleteDirectory($folder);
    }
}
