<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentContainer;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DockerDriverLauncher;
use App\Drivers\KeptDriverLauncher;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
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
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * A driver that stays open between turns, held by the real scripts of the agent image with a stand-in for its program.
 */
#[Tests(KeptDriverLauncher::class)]
#[ScriptTest('app/Drivers/resources/journal-provider-keep.sh')]
#[ScriptTest('app/Drivers/resources/journal-provider-attach.sh')]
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

        $this->docker->detachedRunner = function (ExecStart $start) use ($root): void {
            $inside = Mount::DRIVER_STDIO_FOLDER.'/';
            $outside = new AgentContainer($this->actorId)->sharedFolderIn($root).'/';
            $command = array_map(str_replace($inside, $outside, ?), $start->command);
            $line = implode(' ', array_map(escapeshellarg(...), ["{$root}/bin/".basename($command[0]), ...array_slice($command, 1)]));

            Process::env($this->environmentIn($root))->run(['sh', '-c', "{$line} > /dev/null 2>&1 &"]);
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

    public function test_a_partial_line_survives_the_poll_and_a_kept_turn_leaves_the_provider_open(): void
    {
        $folder = $this->scriptFolder();
        $attach = base_path(self::SCRIPTS.'/journal-provider-attach.sh');
        $script = <<<'SH'
            set -eu
            mkdir -p "$1/turn"
            mkfifo "$1/turn/in" "$1/turn/out"
            exec 3<> "$1/turn/in" 4<> "$1/turn/out"
            setsid sh -c 'cat "$1/in" > "$1/received"' sh "$1/turn" 3>&- 4>&- &
            provider=$!
            trap 'kill -s TERM -- "-$provider" 2>/dev/null || :' EXIT
            printf '%s\n' "$provider" > "$1/turn/provider.group"
            { printf 'part'; sleep 1.2; printf '%s\n' 'ial' '{"journal":"keep"}'; } |
                sh "$2" "$1/turn" 3>&- 4>&- > "$1/opened"
            kill -0 "$provider"
            exec 3>&- 4>&-
            wait "$provider"
            cat "$1/turn/received"
            SH;

        $result = Process::timeout(10)->run(['sh', '-c', $script, 'test', $folder, $attach]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame("partial\n", $result->output());
    }

    public function test_the_turn_ends_when_the_provider_output_closes_while_input_is_open(): void
    {
        $folder = $this->scriptFolder();
        $attach = base_path(self::SCRIPTS.'/journal-provider-attach.sh');
        $script = <<<'SH'
            set -eu
            mkdir -p "$1/turn"
            mkfifo "$1/turn/in" "$1/turn/out" "$1/input" "$1/opened"
            exec 3<> "$1/turn/in" 4<> "$1/turn/out" 5<> "$1/input"
            setsid sh -c 'cat "$1/in" > /dev/null' sh "$1/turn" 3>&- 4>&- 5>&- &
            provider=$!
            trap 'kill -s TERM -- "-$provider" 2>/dev/null || :' EXIT
            printf '%s\n' "$provider" > "$1/turn/provider.group"
            sh "$2" "$1/turn" <&5 3>&- 4>&- 5>&- > "$1/opened" &
            turn=$!
            exec 6< "$1/opened"
            IFS= read -r opened <&6
            printf 'ready\n' >&4
            IFS= read -r ready <&6
            exec 4>&-
            wait "$turn"
            if wait "$provider"; then exit 1; fi
            SH;

        $result = Process::timeout(5)->run(['sh', '-c', $script, 'test', $folder, $attach]);

        $this->assertTrue($result->successful(), $result->errorOutput());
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
