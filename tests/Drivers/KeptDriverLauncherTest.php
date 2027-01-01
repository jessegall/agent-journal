<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Data\KeptDriverData;
use App\Drivers\DockerDriverLauncher;
use App\Drivers\KeptDriverLauncher;
use App\Drivers\KeptDriverStore;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeptDriverLauncher::class)]
final class KeptDriverLauncherTest extends EngineTestCase
{
    use RunsAgentScripts;

    /**
     * A program that answers each line with its own process and what it was told.
     */
    private const string PROGRAM = "#!/bin/sh\nwhile read -r line; do echo \"\$\$ \$line\"; done\n";

    /**
     * What stands in for socat: it runs the command for each connection, with the connection as its input and output.
     */
    private const string SOCAT = <<<'PHP'
        #!/usr/bin/env php
        <?php
        [, , , $listen, $run] = $argv;
        $server = stream_socket_server('unix://'.explode(',', substr($listen, 12))[0]);
        while ($client = stream_socket_accept($server, -1)) {
            proc_close(proc_open(explode(' ', substr($run, 5)), [$client, $client, STDERR], $pipes));
            fclose($client);
        }
        PHP;

    private string $actorId;

    private SeenDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actorId = $this->newActor()->actorId();
        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $root = $this->scriptFolder();

        config(['journal.accounts.driver_stdio_root' => $root]);

        foreach (['claude' => self::PROGRAM, 'socat' => self::SOCAT, 'journal-trust-folder' => "#!/bin/sh\n"] as $name => $program) {
            File::put("{$root}/bin/{$name}", $program);
            File::chmod("{$root}/bin/{$name}", 0755);
        }

        foreach (['journal-provider', 'journal-provider-keep', 'journal-provider-attach'] as $name) {
            File::copy(base_path(self::SCRIPTS."/{$name}.sh"), "{$root}/bin/{$name}");
            File::chmod("{$root}/bin/{$name}", 0755);
        }

        $this->docker->detachedRunner = function (ExecStart $start) use ($root): int|null {
            $inside = Mount::DRIVER_STDIO_FOLDER.'/';
            $outside = new AgentContainer($this->actorId)->sharedFolderIn($root).'/';
            $command = array_map(str_replace($inside, $outside, ?), $start->command);

            if ($command[0] === 'sh') {
                return Process::env($this->environmentIn($root))->timeout(10)->run($command)->exitCode();
            }

            $line = implode(' ', array_map(escapeshellarg(...), ["{$root}/bin/".basename($command[0]), ...array_slice($command, 1)]));

            Process::env($this->environmentIn($root))->run(['sh', '-c', "{$line} > /dev/null 2>&1 &"]);

            return null;
        };
    }

    public function test_the_next_turn_goes_on_in_the_driver_of_the_last_one_and_answers_to_its_token(): void
    {
        $kept = $this->app->make(KeptDriverLauncher::class);

        $this->assertFalse($kept->hasOpenDriver($this->actorId));

        $first = $this->turn('token-1');
        $program = $this->programOf($first, 'one');
        $first->letGo();
        $this->endRun('token-1');

        $this->assertTrue($kept->hasOpenDriver($this->actorId));

        $second = $this->turn('token-2');

        $this->assertSame($program, $this->programOf($second, 'two'));
        $this->assertCount(1, $this->docker->execs);

        $runs = $this->app->make(DriverRunStore::class);

        $this->assertSame(
            $runs->findFirst(DriverRunFilters::byToken('token-2')->open())->get()->id,
            $runs->findFirst(DriverRunFilters::byToken('token-1')->open())->get()->id,
        );

        $second->close();
    }

    public function test_a_turn_that_does_not_end_well_ends_the_driver(): void
    {
        $first = $this->turn('token-1');
        $program = $this->programOf($first, 'one');
        $first->close();
        $this->endRun('token-1');

        $second = $this->turn('token-2');

        $this->assertNotSame($program, $this->programOf($second, 'two'));
        $this->assertCount(2, $this->docker->execs);

        $second->close();
    }

    public function test_a_driver_that_outlives_its_attach_script_is_ended_before_the_next_one_starts(): void
    {
        $this->leaveDriversRunning();

        $first = $this->turn('token-1');
        $program = $this->programOf($first, 'one');
        $first->letGo();
        $this->endRun('token-1');

        Sleep::fake();

        $second = $this->turn('token-2', model: 'opus');

        $this->assertFalse(posix_kill((int) $program, 0));
        $this->assertNotSame($program, $this->programOf($second, 'two'));
        $this->assertCount(3, $this->docker->execs);

        $second->close();
    }

    public function test_a_driver_that_does_not_end_when_asked_is_killed(): void
    {
        $program = str_replace("#!/bin/sh\n", "#!/bin/sh\ntrap '' TERM\n", self::PROGRAM);

        File::put(config('journal.accounts.driver_stdio_root').'/bin/claude', $program);
        $this->leaveDriversRunning();

        $first = $this->turn('token-1');
        $program = $this->programOf($first, 'one');
        $first->letGo();
        $this->endRun('token-1');

        Sleep::fake();

        $second = $this->turn('token-2', model: 'opus');

        $this->assertFalse(posix_kill((int) $program, 0));

        $second->close();
    }

    public function test_a_number_left_by_a_replaced_container_ends_no_program_that_has_it_now(): void
    {
        $other = Process::start(['setsid', 'sleep', '30']);
        $root = config('journal.accounts.driver_stdio_root');
        $folder = new AgentContainer($this->actorId)->sharedFolderIn($root).'/left';

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/provider.group", "{$other->id()}\n");

        $left = KeptDriverData::from(['folder' => 'left', 'digest' => 'old', 'tokenHash' => 'old']);

        $this->app->make(KeptDriverStore::class)->put($this->actorId, $left);

        $turn = $this->turn('token-1');

        $this->assertTrue($other->running());
        $this->assertDirectoryDoesNotExist($folder);

        $turn->close();
        $other->signal(SIGKILL);
    }

    public function test_a_driver_that_is_no_longer_remembered_is_ended_with_the_others_still_open(): void
    {
        $first = $this->turn('token-1');
        $program = $this->programOf($first, 'one');
        $first->letGo();
        $this->endRun('token-1');
        $this->app->make(KeptDriverStore::class)->take($this->actorId);

        $this->app->make(DockerDriverLauncher::class)->endOpenDrivers($this->actorId);

        $this->assertFalse(posix_kill((int) $program, 0));
    }

    /**
     * Leaves out of the attach script the line that ends the driver, as when it is killed before it gets there.
     */
    private function leaveDriversRunning(): void
    {
        $script = config('journal.accounts.driver_stdio_root').'/bin/journal-provider-attach';
        $endingLine = 'kill -s TERM -- "-$group" 2> /dev/null || :';

        $this->assertStringContainsString($endingLine, File::get($script));

        File::put($script, str_replace($endingLine, ':', File::get($script)));
    }

    /**
     * The connection of a turn whose run has this token.
     */
    private function turn(string $token, string $model = 'haiku'): DriverConnection
    {
        $this->dispatch(new CreateDriverRunCommand(
            $this->actorId,
            'inbox:1',
            DriverRun::hashOf($token),
            StreamJsonDriver::class,
        ));

        $environment = new EnvironmentVariableBag()->with('JOURNAL_TOKEN', $token);

        $start = new DriverProcessOptions(
            $this->actorId,
            'claude',
            ['--model', $model, '--session-id', $token],
            sys_get_temp_dir(),
            $environment,
            accountId: None::create(),
        );

        return $this->app->make(DockerDriverLauncher::class)->start($start->stayingOpen(['--model', $model]));
    }

    /**
     * The process of the program at the other end, which it answers each line with.
     */
    private function programOf(DriverConnection $connection, string $words): string
    {
        $connection->write($words);

        [$program, $told] = explode(' ', $connection->readLine()->get());

        $this->assertSame($words, $told);

        return $program;
    }

    /**
     * @param  string  $token
     * @return void
     */
    private function endRun(string $token): void
    {
        $run = $this->app->make(DriverRunStore::class)->findFirst(DriverRunFilters::byToken($token)->open())->get();

        $this->dispatch(new EndDriverRunCommand($run->id));
    }
}
