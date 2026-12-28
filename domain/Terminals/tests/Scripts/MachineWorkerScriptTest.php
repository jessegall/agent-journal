<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Files\MachineWorkerFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/resources/terminal/connect-worker.sh')]
final class MachineWorkerScriptTest extends EngineTestCase
{
    #[TestWith([200, 0])]
    #[TestWith([401, 1])]
    public function test_the_worker_reports_with_a_pin_and_stops_when_its_key_is_refused(int $status, int $exit): void
    {
        $folder = sys_get_temp_dir().'/connect-worker-'.Str::random(8);
        File::ensureDirectoryExists($folder);
        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        $worker = $this->domain(MachineWorkerFile::class)->contents();
        $key = str_repeat('b', 64);
        $pin = 'sha256//'.base64_encode(str_repeat('x', 32));
        $id = (string) Str::ulid();
        File::put($folder.'/worker.sh', $worker);
        File::put($folder.'/machine.json', json_encode([
            'id' => $id,
            'address' => 'https://host.local:54719',
            'key' => $key,
            'pin' => $pin,
        ], JSON_THROW_ON_ERROR));
        $this->fakeCurl($folder, $status);

        $result = Process::path($folder)->env(['PATH' => $folder.':'.getenv('PATH')])
            ->run(['sh', $folder.'/worker.sh', $folder.'/machine.json', '--once']);

        $this->assertSame($exit, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString('https://host.local:54719/machines/next', File::get($folder.'/arguments'));
        $this->assertStringContainsString($pin, File::get($folder.'/arguments'));
        $this->assertStringNotContainsString($key, File::get($folder.'/arguments'));
        $this->assertStringContainsString($key, File::get($folder.'/headers'));
        $body = json_decode(File::get($folder.'/body'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($id, $body['machine']);
        $this->assertArrayHasKey('reading', $body);
    }

    public function test_a_verified_update_takes_over_under_the_same_process_id(): void
    {
        $folder = $this->connectedMachine();
        File::put($folder.'/state/update-requested', 'yes');
        $script = <<<'SH'
            #!/bin/sh
            sed -n 1p worker/pid > before
            printf '%s\n' "$$" > after
            SH;
        $update = [
            'name' => 'Laptop 2',
            'status' => 'online',
            'label' => 'Online',
            'workerUpdate' => [
                'digest' => hash('sha256', $script),
                'script' => $script,
            ],
        ];
        File::put($folder.'/reply.json', json_encode($update, JSON_THROW_ON_ERROR));
        $this->fakeCurl($folder, 200);

        $result = Process::path($folder)->env(['PATH' => $folder.':'.getenv('PATH')])
            ->run(['sh', $folder.'/connect-worker.sh', $folder.'/machine.json', '--once']);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertSame(File::get($folder.'/before'), File::get($folder.'/after'));
    }

    public function test_the_machine_pauses_itself_between_two_questions_so_the_journal_never_has_to(): void
    {
        $folder = $this->connectedMachine();
        File::put($folder.'/codes', "200\n000\n401\n");
        $this->addProgram($folder, 'sleep', 'printf "%s\n" "$1" >> pauses');
        $this->addProgram($folder, 'curl', <<<'SH'
            cat > /dev/null
            while [ "$#" -gt 0 ]; do
                [ "$1" != --output ] || printf '%s\n' '{"name":"Laptop 2","status":"online","label":"Online"}' > "$2"
                shift
            done
            sed -n 1p codes | tr -d '\n'
            sed 1d codes > codes.next
            mv codes.next codes
            SH);

        Process::path($folder)->env(['PATH' => $folder.':'.getenv('PATH')])
            ->run(['sh', $folder.'/connect-worker.sh', $folder.'/machine.json']);

        $this->assertSame("5\n5\n", File::get($folder.'/pauses'));
    }

    public function test_a_run_the_journal_no_longer_moves_takes_turns_again(): void
    {
        $folder = $this->connectedMachine();
        $moving = strtolower((string) Str::ulid());
        $ended = strtolower((string) Str::ulid());

        foreach ([$moving, $ended] as $run) {
            File::ensureDirectoryExists($folder.'/state/runs/'.$run);
            File::put($folder.'/state/runs/'.$run.'/snapshot-requested', '');
            File::put($folder.'/state/runs/'.$run.'/move-snapshot-sent', '');
        }

        $reply = ['name' => 'Laptop 2', 'status' => 'online', 'label' => 'Online', 'snapshotRuns' => [$moving]];
        File::put($folder.'/reply.json', json_encode($reply, JSON_THROW_ON_ERROR));
        $this->fakeCurl($folder, 200);

        $result = Process::path($folder)->env(['PATH' => $folder.':'.getenv('PATH')])
            ->run(['sh', $folder.'/connect-worker.sh', $folder.'/machine.json', '--once']);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertFileExists($folder.'/state/runs/'.$moving.'/snapshot-requested');
        $this->assertFileDoesNotExist($folder.'/state/runs/'.$ended.'/snapshot-requested');
        $this->assertFileDoesNotExist($folder.'/state/runs/'.$ended.'/move-snapshot-sent');
    }

    /**
     * A folder as a connected machine keeps it, with the worker and the key it reports with.
     */
    private function connectedMachine(): string
    {
        $folder = sys_get_temp_dir().'/connect-worker-'.Str::random(8);
        File::ensureDirectoryExists($folder.'/state');
        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));
        File::put($folder.'/connect-worker.sh', $this->domain(MachineWorkerFile::class)->contents());
        File::put($folder.'/machine.json', json_encode([
            'id' => (string) Str::ulid(),
            'address' => 'https://host.local:54719',
            'key' => str_repeat('b', 64),
        ], JSON_THROW_ON_ERROR));

        return $folder;
    }

    /**
     * Puts a program of these lines before the machine's own.
     */
    private function addProgram(string $folder, string $name, string $lines): void
    {
        File::put($folder.'/'.$name, "#!/bin/sh\n{$lines}\n");
        File::chmod($folder.'/'.$name, 0755);
    }

    /**
     * Records the client request and answers as a journal would.
     */
    private function fakeCurl(string $folder, int $status): void
    {
        $script = <<<SH
            #!/bin/sh
            cat > headers
            printf '%s\n' "\$@" > arguments
            while [ "\$#" -gt 0 ]; do
                case "\$1" in
                    --output)
                        if [ -f reply.json ]; then
                            cp reply.json "\$2"
                        else
                            printf '%s\n' '{"name":"Laptop 2","status":"online","label":"Online"}' > "\$2"
                        fi
                        shift ;;
                    --data-binary) printf '%s\n' "\$2" > body; shift ;;
                esac
                shift
            done
            printf '%s' {$status}

            SH;
        File::put($folder.'/curl', $script);
        File::chmod($folder.'/curl', 0755);
    }
}
