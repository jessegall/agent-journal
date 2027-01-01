<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DockerDriverLauncher;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('app/Drivers/resources/journal-provider-keep.sh')]
final class ProviderKeepScriptTest extends EngineTestCase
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

        $this->docker->detachedRunner = function (ExecStart $start) use ($root): void {
            $inside = Mount::DRIVER_STDIO_FOLDER.'/';
            $outside = new AgentContainer($this->actorId)->sharedFolderIn($root).'/';
            $command = array_map(str_replace($inside, $outside, ?), $start->command);
            $line = implode(' ', array_map(escapeshellarg(...), ["{$root}/bin/".basename($command[0]), ...array_slice($command, 1)]));

            Process::env($this->environmentIn($root))->run(['sh', '-c', "{$line} > /dev/null 2>&1 &"]);
        };
    }

    public function test_a_turn_with_other_arguments_starts_its_own_driver_once_the_open_one_is_gone(): void
    {
        $first = $this->turn('token-1');
        $program = $this->programOf($first, 'one');
        $first->letGo();
        $this->endRun('token-1');

        $second = $this->turn('token-2', model: 'opus');

        $this->assertFalse(posix_kill((int) $program, 0));
        $this->assertNotSame($program, $this->programOf($second, 'two'));

        $second->close();
    }

    public function test_a_driver_without_a_turn_ends_after_its_time_and_costs_hardly_a_program_until_then(): void
    {
        $root = $this->keep("#!/bin/sh\nexec cat\n", seconds: 1);

        $this->assertDirectoryDoesNotExist("{$root}/kept");
        $this->assertLessThanOrEqual(8, count(File::lines("{$root}/started")));
    }

    public function test_a_driver_that_ends_by_itself_takes_its_folder_along_at_once(): void
    {
        $root = $this->keep("#!/bin/sh\nexit 3\n", seconds: 900);

        $this->assertDirectoryDoesNotExist("{$root}/kept");
    }

    public function test_a_driver_whose_folder_is_gone_is_ended_also_when_it_does_not_end_when_asked(): void
    {
        $driver = "#!/bin/sh\necho \$\$ > \"\$1/../program\"\nrm -rf -- \"\$1\"\ntrap '' TERM\nexec /bin/sleep 30\n";

        $root = $this->keep($driver, seconds: 1, sleeping: '0.01');

        $this->assertFalse(posix_kill((int) File::get("{$root}/program"), 0));
    }

    /**
     * Holds the driver open for that many seconds without a turn, until it is over, and writes down each program that the
     * scripts start meanwhile; gives back the folder it all stands in. Each of their sleeps takes what is given.
     */
    private function keep(string $driver, int $seconds, string $sleeping = '"$@"'): string
    {
        $root = config('journal.accounts.driver_stdio_root');

        File::ensureDirectoryExists("{$root}/kept");
        File::put("{$root}/bin/journal-provider", $driver);
        File::put("{$root}/bin/socat", "#!/bin/sh\nexec cat > /dev/null\n");

        foreach (['date', 'sleep', 'flock'] as $program) {
            $count = "echo {$program} >> '{$root}/started'";

            $arguments = $program === 'sleep' ? $sleeping : '"$@"';
            $script = "#!/bin/sh\n{$count}\nPATH=\${PATH#*:}\nexec {$program} {$arguments}\n";

            File::put("{$root}/bin/{$program}", $script);
            File::chmod("{$root}/bin/{$program}", 0755);
        }

        Process::env($this->environmentIn($root))
            ->timeout(10)
            ->run(["{$root}/bin/journal-provider-keep", "{$root}/kept", (string) $seconds])
            ->throw();

        return $root;
    }

    public function test_nothing_stays_open_when_the_setting_says_no_minutes(): void
    {
        $this->dispatch(new UpdateSettingCommand(DriverLauncher::OPEN_MINUTES, 0));

        $this->turn('token-1');

        $this->assertStringContainsString('socat', $this->docker->execs[0]['start']->command[0]);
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
