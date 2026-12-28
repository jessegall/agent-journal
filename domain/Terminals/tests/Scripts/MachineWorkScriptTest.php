<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/resources/terminal/lib/machine-work.sh')]
final class MachineWorkScriptTest extends EngineTestCase
{
    #[TestWith([true])]
    #[TestWith([false])]
    public function test_a_prepared_copy_starts_once_and_confirms_the_same_run_on_retry(bool $hasSetsid): void
    {
        $folder = sys_get_temp_dir().'/machine-work-'.Str::random(8);

        File::ensureDirectoryExists($folder.'/bin');

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        $this->installCommands($folder, $hasSetsid);

        $session = strtolower((string) Str::ulid());
        $digest = str_repeat('c', 64);
        $run = $folder.'/runs/'.$session;

        File::ensureDirectoryExists($run.'/copy');
        File::ensureDirectoryExists($folder.'/client/'.$digest);

        $this->installLauncher($folder.'/client/'.$digest.'/launcher.sh');

        Process::run(['mkfifo', $run.'/ready'])->throw();

        File::put($folder.'/offer', json_encode([
            'start' => ['session' => $session],
            'clientDigest' => $digest,
        ], JSON_THROW_ON_ERROR));

        $fixture = <<<'SH'
            . "$1"
            export JOURNAL_TLS_PIN=test
            note_machine_process() { return 0; }
            remove_unowned_lock() { return 0; }
            install_machine_client() { return 0; }
            install_missing_driver() { return 0; }
            prepare_machine_copy() { return 0; }
            admit_machine_start() { return 0; }
            start_on_machine "$2/offer" "$2" https://localhost || :
            IFS= read -r ready < "$3/ready"
            start_on_machine "$2/offer" "$2" https://localhost
            start_on_machine "$2/offer" "$2" https://localhost
            SH;

        $path = base_path('domain/Terminals/resources/terminal/lib/machine-work.sh');

        $result = Process::path($folder)->env(['PATH' => $folder.'/bin'])->timeout(2)
            ->run(['/bin/sh', '-c', $fixture, 'machine-work-fixture', $path, $folder, $run]);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertSame($session."\n".$session."\n", $result->output());
        $this->assertSame($session."\n", File::get($run.'/starts'));
        $this->assertSame($hasSetsid, File::exists($run.'/used-setsid'));
    }

    /**
     * The program path contains only the fixture commands and, when chosen, a setsid entry.
     */
    private function installCommands(string $folder, bool $hasSetsid): void
    {
        foreach (['cat', 'cp', 'jq', 'mkdir', 'rm', 'rmdir', 'sh'] as $command) {
            $path = Process::run(['/bin/sh', '-c', 'command -v "$1"', 'locate', $command])->throw()->output();

            File::link(trim($path), $folder.'/bin/'.$command);
        }

        if ($hasSetsid) {
            $script = <<<'SH'
                #!/bin/sh
                : > "$JOURNAL_MACHINE_RUN/used-setsid"
                exec "$@"
                SH;

            File::put($folder.'/bin/setsid', $script);

            File::chmod($folder.'/bin/setsid', 0700);
        }
    }

    /**
     * The launcher records exactly one run without starting a real driver or looking for a sign-in.
     */
    private function installLauncher(string $path): void
    {
        $script = <<<'SH'
            #!/bin/sh
            jq -r '.session' >> "$JOURNAL_MACHINE_RUN/starts"
            : > "$JOURNAL_MACHINE_RUN/started"
            printf 'ready\n' > "$JOURNAL_MACHINE_RUN/ready"
            SH;

        File::put($path, $script);
    }
}
