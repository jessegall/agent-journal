<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The script that divides the memory of the machine: it gives Docker the memory a user chose, with everything that ran
 * started again, and the old amount back when the journal does not answer after it.
 */
#[TestSubject('scripts/machine.sh')]
final class MachineScriptTest extends EngineTestCase
{
    private RecordedDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker->stop();

        parent::tearDown();
    }

    public function test_a_round_reports_that_docker_can_be_resized_and_the_projects_that_stop_with_it(): void
    {
        $this->openMachine('docker-resized');

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame("orbstack\n", $this->updateFile('docker-app'));
        $this->assertSame("journal-fake\nwebshop\n", $this->updateFile('docker-projects'));
        $this->assertSame('', $this->updateFile('docker-resize'));
    }

    public function test_a_round_reports_what_the_services_do_for_a_journal_whose_updater_has_no_docker(): void
    {
        $this->openMachine('services-reported', hasApp: false);

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertStringContainsString('/journal-fake-web-1', $this->updateFile('services'));
        $this->assertStringContainsString("journal-fake-app-1\t13.02%", $this->updateFile('usage'));
        $this->assertStringContainsString('/up', $this->updateFile('logs/journal-fake-app-1'));
        $this->assertNotSame('', $this->updateFile('reported'));
    }

    public function test_a_round_reports_whose_sign_ins_programs_keep_here_and_never_a_key(): void
    {
        $this->openMachine('services-reported', hasApp: false);

        $files = $this->app->make(Filesystem::class);
        $files->ensureDirectoryExists("{$this->docker->home}/.config/tunler");
        $files->copyDirectory(base_path('domain/JournalLinks/resources'), "{$this->docker->home}/domain/JournalLinks/resources");
        $files->copyDirectory(base_path('resources/sign-ins'), "{$this->docker->home}/resources/sign-ins");

        $files->put(
            "{$this->docker->home}/.config/tunler/config.json",
            '{"hosts": {"a.example": {"user": "ada", "secret": "the-secret"}}}',
        );

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame("tunler\t1\tada\ta.example\n", $this->updateFile('sign-ins'));
    }

    public function test_without_an_app_that_takes_an_amount_nothing_is_reported_and_a_request_does_nothing(): void
    {
        $this->openMachine('docker-resized', hasApp: false);
        $this->request(12288);

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame('', $this->updateFile('docker-app'));
        $this->assertSame('', $this->updateFile('docker-resize'));
    }

    public function test_a_request_restarts_docker_with_the_memory_and_starts_everything_that_ran(): void
    {
        $this->openMachine('docker-resized');
        $this->request(12288);

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['set 12288', 'stop', 'open -a OrbStack'], $this->appCalls());
        $this->assertStringContainsString("state=applied\nfrom=10240\nto=12288\n", $this->updateFile('docker-resize'));
        $this->assertSame('', $this->requestFile('docker-memory'));

        $calls = $this->docker->calls();
        $stopped = array_find_key($calls, static fn (string $call): bool => str_contains($call, 'compose stop --timeout 1890 turns'));
        $started = array_find_key($calls, static fn (string $call): bool => str_contains($call, 'start 1a2b3c4d5e6f'));

        $this->assertNotNull($stopped);
        $this->assertGreaterThan($stopped, $started);
    }

    public function test_a_restart_that_was_asked_for_keeps_the_memory_and_starts_docker_anew(): void
    {
        $this->openMachine('docker-resized');
        $this->app->make(Filesystem::class)->put("{$this->docker->home}/storage/installation/requests/docker-restart", 'yes'.PHP_EOL);

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['set 10240', 'stop', 'open -a OrbStack'], $this->appCalls());
        $this->assertStringContainsString("state=applied\nfrom=10240\nto=10240\n", $this->updateFile('docker-resize'));
        $this->assertSame('', $this->requestFile('docker-restart'));
    }

    public function test_docker_gets_its_old_memory_back_when_the_journal_does_not_answer(): void
    {
        $this->openMachine('docker-resized-journal-silent');
        $this->request(12288);

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $calls = ['set 12288', 'stop', 'open -a OrbStack', 'set 10240', 'stop', 'open -a OrbStack'];
        $this->assertSame($calls, $this->appCalls());
        $this->assertStringContainsString("state=failed\nfrom=10240\nto=12288\n", $this->updateFile('docker-resize'));
    }

    public function test_a_round_reports_docker_desktop_below_the_normal_priority(): void
    {
        $this->openMachine('docker-resized', hasApp: false);

        $this->docker->addExecutable('uname', <<<'SH'
            #!/bin/sh
            [ "$#" -gt 0 ] && exec /bin/uname "$@"
            echo Darwin

            SH);

        $this->docker->addExecutable('ps', <<<'SH'
            #!/bin/sh
            printf '%s\n' '30 /Applications/Docker.app/Contents/MacOS/com.docker.virtualization' '31 limactl hostagent'

            SH);

        $this->assertTrue($this->round()->hasSucceeded());
        $this->assertSame("1\n", $this->updateFile('docker-low-rounds'));
    }

    public function test_a_development_update_starts_only_the_services_added_by_its_installed_commit(): void
    {
        $this->openMachine('development-services-added', hasApp: false);

        $this->docker->addExecutable('git', "#!/bin/sh\nprintf 'services: {}\\n'\n");
        $files = $this->app->make(Filesystem::class);
        $home = $this->docker->home;
        $request = "$home/storage/installation/reports/development-services";
        $before = str_repeat('a', 40);
        $after = str_repeat('b', 40);
        $changed = "$before $after\n";
        $files->put($request, $changed);
        $files->put("$home/.installed-commit", "$before\n");

        $this->assertTrue($this->round()->hasSucceeded());

        $command = 'compose --project-directory . -f ./compose.yaml -f ./compose.override.yaml'
            .' up -d --no-deps --no-recreate --no-build copies';
        $this->assertNotContains($command, $this->docker->calls());

        $files->put($request, $changed);
        $files->put("$home/.installed-commit", "$after\n");

        $this->assertTrue($this->round()->hasSucceeded());
        $this->assertContains($command, $this->docker->calls());
        $this->assertFileDoesNotExist($request);
    }

    public function test_a_development_update_builds_every_image_that_holds_code_and_starts_it_anew(): void
    {
        $this->openMachine('development-services-added', hasApp: false);

        $this->docker->addExecutable('git', "#!/bin/sh\nprintf 'services: {}\\n'\n");
        $files = $this->app->make(Filesystem::class);
        $home = $this->docker->home;
        $after = str_repeat('b', 40);
        $files->put("{$home}/storage/installation/reports/development-services", str_repeat('a', 40)." {$after}\n");
        $files->put("{$home}/.installed-commit", "{$after}\n");

        $this->assertTrue($this->round()->hasSucceeded());

        $compose = 'compose --project-directory . -f ./compose.yaml -f ./compose.override.yaml';
        $this->assertContains("{$compose} build web credentials hooks", $this->docker->calls());
        $this->assertContains("{$compose} up -d --no-deps --no-build web credentials hooks signals", $this->docker->calls());
    }

    /**
     * Opens a machine with the recorded Docker of 10240 megabytes, and the app that sets it unless told otherwise.
     */
    private function openMachine(string $recording, bool $hasApp = true): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__)."/Recordings/Docker/{$recording}.json");

        $files = $this->app->make(Filesystem::class);
        $files->ensureDirectoryExists("{$this->docker->home}/storage/installation/requests");
        $files->ensureDirectoryExists("{$this->docker->home}/storage/installation/reports");
        $files->put("{$this->docker->home}/memory", '10240');

        if ($hasApp) {
            $this->docker->addExecutable('orbctl', <<<SH
                #!/bin/sh
                cd {$this->docker->home}
                case "\$1 \${2:-}" in
                    'config show') printf 'memory_mib: %s\\n' "\$(cat memory)" ;;
                    'config set') printf '%s' "\$4" > memory; printf 'set %s\\n' "\$4" >> app-calls ;;
                    *) printf '%s\\n' "\$1" >> app-calls ;;
                esac

                SH);

            $this->docker->addExecutable('launchctl', "#!/bin/sh\nexit 1\n");
            $this->docker->addExecutable('open', <<<SH
                #!/bin/sh
                printf 'open %s\n' "\$*" >> {$this->docker->home}/app-calls

                SH);
        }

        $this->docker->addExecutable('machine-round', <<<SH
            #!/bin/sh
            exec sh {$this->scriptPath()} {$this->docker->home} {$this->docker->home}/storage/installation/reports once

            SH);
    }

    /**
     * Runs one round of the script, which waits a second at most for the journal.
     */
    private function round(): ShellRun
    {
        $program = "{$this->docker->home}/round.sh";

        file_put_contents($program, "exec machine-round\n");

        return $this->docker->run($program, ['JOURNAL_WAIT_SECONDS' => '1']);
    }

    /**
     * Requests that amount of memory for Docker, as the journal does.
     */
    private function request(int $megabytes): void
    {
        file_put_contents("{$this->docker->home}/storage/installation/requests/docker-memory", $megabytes.PHP_EOL);
    }

    /**
     * What the request file holds, asked for or taken; nothing when it is done.
     */
    private function requestFile(string $name): string
    {
        $asked = "{$this->docker->home}/storage/installation/requests/{$name}";
        $taken = "{$this->docker->home}/.update/requests/{$name}";

        return is_file($asked) || is_file($taken) ? $name : '';
    }

    /**
     * What the report holds; nothing without the file.
     */
    private function updateFile(string $name): string
    {
        $path = "{$this->docker->home}/storage/installation/reports/{$name}";

        return is_file($path) ? (string) file_get_contents($path) : '';
    }

    /**
     * What the app of Docker was told, in order.
     *
     * @return list<string>
     */
    private function appCalls(): array
    {
        $calls = (string) file_get_contents("{$this->docker->home}/app-calls");

        return explode(PHP_EOL, trim($calls));
    }

    private function scriptPath(): string
    {
        return base_path('scripts/machine.sh');
    }
}
