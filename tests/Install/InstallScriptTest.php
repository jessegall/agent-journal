<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The one-line installer, run for real as a shell script against a docker that answers from a recording, with the
 * branch's tarball served from a local folder.
 */
#[TestSubject('install.sh')]
final class InstallScriptTest extends EngineTestCase
{
    use NamesReleaseImages;

    /**
     * The bit of a file's mode that lets every user read it.
     */
    private const int READABLE_BY_OTHERS = 0004;

    /**
     * The bit of a file's mode that lets its owner run it.
     */
    private const int RUNNABLE_BY_OWNER = 0100;

    private const string BUILDING_FILE = 'storage/installation/reports/building-artifact-viewer';

    private const string COMPOSE_BUILD = 'compose build';

    private const string VIEWER_BUILD = 'compose build artifact-viewer';

    private const string VIEWER_UP = 'compose up -d --no-build artifact-viewer guest-chat';

    private const string COMPOSE_UP = 'compose up -d --no-build';

    private const string DEMO_FOLDER = 'compose run --rm --no-deps -T queue mkdir -p /srv/journal/driver-stdio/demo-sockets';

    /**
     * A journal name with a space and an apostrophe, both of which the settings must keep.
     */
    private const string JOURNAL_NAME = "Lee's lab";

    private const string MIGRATE = 'compose exec -T app php artisan migrate --force';

    private const string AGENT_IMAGE_BUILD = 'compose exec -T app php artisan agent-images:build';

    private const string COMPOSE_DOWN = 'compose down --volumes --remove-orphans';

    private const string DOCKER_VERSION_LOOK = 'info --format {{.ServerVersion}}';

    private RecordedDocker|null $docker = null;

    private ReleaseRepository|null $repository = null;

    /**
     * @var list<resource>
     */
    private array $listeners = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        foreach ($this->listeners as $listener) {
            fclose($listener);
        }

        $this->listeners = [];

        parent::tearDown();
    }

    public function test_a_fresh_install_starts_the_journal_and_says_the_first_user_is_made_on_the_setup_page(): void
    {
        $docker = $this->installedDocker();
        $port = $this->freePort();

        $run = $this->install($docker, ['APP_PORT' => (string) $port]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertFileExists($this->folder($docker).'/compose.yaml');

        $start = array_search(self::COMPOSE_UP, $docker->calls(), true);
        $migration = array_search(self::MIGRATE, $docker->calls(), true);

        $this->assertIsInt($start);
        $this->assertGreaterThan($start, $migration);
        $this->assertContains(self::DEMO_FOLDER, array_slice($docker->calls(), 0, $start));

        $actual = array_search(self::AGENT_IMAGE_BUILD, $docker->calls(), true);

        $this->assertGreaterThan(
            $migration,
            $actual,
        );

        $this->assertStringContainsString("http://localhost:$port/setup", $run->output);

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{40}$/',
            trim((string) file_get_contents($this->folder($docker).'/.installed-commit')),
        );
    }

    public function test_one_build_without_the_viewer_of_shared_artifacts_comes_before_the_journal_answers(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $calls = $docker->calls();
        $migration = array_search(self::MIGRATE, $calls, true);
        $before = array_slice($calls, 0, $migration);

        $this->assertSame([self::COMPOSE_BUILD], array_values(array_filter($before, $this->isBuild(...))));
        $this->assertGreaterThan($migration, array_search(self::VIEWER_BUILD, $calls, true));
        $this->assertSame(self::VIEWER_UP, array_last($calls));
        $this->assertLessThan(
            strpos($run->output, $this->terminalText('install.viewer_building')),
            strpos($run->output, '/setup'),
        );
        $this->assertStringContainsString('artifact-sharing', $this->settings($docker)['COMPOSE_PROFILES']);
        $this->assertFileDoesNotExist($this->folder($docker).'/'.self::BUILDING_FILE);
    }

    #[TestWith([self::COMPOSE_BUILD])]
    #[TestWith([self::VIEWER_BUILD])]
    public function test_the_viewer_of_shared_artifacts_is_switched_on_only_once_it_is_built(string $call): void
    {
        $docker = $this->installedDocker();
        $docker->cutAt($call);

        $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertStringNotContainsString(
            'artifact-sharing',
            $this->settings($docker)['COMPOSE_PROFILES'] ?? '',
        );
        $this->assertFileExists($this->folder($docker).'/'.self::BUILDING_FILE);
    }

    public function test_a_viewer_of_shared_artifacts_that_does_not_build_leaves_the_journal_installed(): void
    {
        $docker = $this->installedDocker();
        $docker->respondOnceAs($this->recording('build-failed'), self::COMPOSE_BUILD, self::VIEWER_BUILD);

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertFileExists($this->folder($docker).'/.installed-commit');
        $this->assertStringContainsString($this->terminalText('install.viewer_later'), $run->errorOutput);
        $this->assertNotContains(self::VIEWER_UP, $docker->calls());
        $this->assertFileDoesNotExist($this->folder($docker).'/'.self::BUILDING_FILE);
    }

    public function test_a_release_that_names_its_images_is_installed_without_building_one(): void
    {
        $docker = $this->installedDocker();
        $docker->respond(['info', '--format', '{{.Architecture}}'], "x86_64\n");
        $docker->respond(['pull', '@ANY@']);
        $docker->respond(['tag', '@ANY@', '@ANY@']);
        $docker->respond([
            'build', '--file', '@ANY@', '--target', 'tunnel-with-ngrok', '--build-arg', '@ANY@', '--tag', '@ANY@', '.',
        ]);
        $this->releaseNamingItsImages($docker);

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame(
            [],
            array_values(array_filter($docker->calls(), $this->isBuild(...))),
            $run->errorOutput.implode("\n", $docker->calls()),
        );
        $this->assertCount(6, preg_grep('~^pull ghcr\.io/jessegall/agent-journal-[a-z-]+@sha256:~', $docker->calls()));
        $this->assertContains(self::VIEWER_UP, $docker->calls());
    }

    public function test_an_install_over_ssh_prints_the_port_forwarding_command(): void
    {
        $port = $this->freePort();

        $run = $this->install($this->installedDocker(), [
            'APP_PORT' => (string) $port,
            'SSH_CONNECTION' => '203.0.113.7 51000 198.51.100.2 22',
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString("{$port}:localhost:{$port}", $run->output);
        $this->assertStringContainsString('@198.51.100.2', $run->output);
    }

    public function test_an_install_sets_up_the_updater_as_a_service_and_restarts_one_that_runs(): void
    {
        $docker = $this->installedDocker();

        $docker->addExecutable('systemctl', "#!/bin/sh\necho \"\$*\" >> \"\$HOME/systemctl-calls\"\n");

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_SYSTEMD_SYSTEM' => "{$docker->home}/units",
            'XDG_CONFIG_HOME' => "{$docker->home}/config",
        ]);

        $calls = (string) file_get_contents("{$docker->home}/systemctl-calls");

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('restart journal-updater-', $calls);
        $this->assertStringContainsString('journal-updater-', $calls);
        $this->assertDirectoryExists($this->folder($docker).'/storage/installation/reports');
    }

    public function test_a_machine_without_jq_still_installs_the_journal(): void
    {
        $docker = $this->installedDocker();

        $docker->removeTool('jq');

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertFileExists($this->folder($docker).'/compose.yaml');
    }

    #[TimeLimit(seconds: 10, reason: 'It installs into two folders and then replaces one of them.')]
    public function test_two_folders_of_one_name_install_side_by_side_and_replacing_the_second_keeps_the_first(): void
    {
        $docker = $this->installedDocker();
        $first = $docker->home.'/work/journal';
        $second = $docker->home.'/play/journal';

        mkdir(dirname($first));
        mkdir(dirname($second));

        $firstRun = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_FOLDER' => $first,
        ], hasFolder: false);

        $secondRun = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_FOLDER' => $second,
        ], hasFolder: false);

        $this->assertTrue($firstRun->hasSucceeded(), $firstRun->errorOutput);
        $this->assertTrue($secondRun->hasSucceeded(), $secondRun->errorOutput);

        $firstName = $this->composeNameOf($first);

        $this->assertNotSame($firstName, $this->composeNameOf($second));

        $haystack = (string) file_get_contents($first.'/.env');

        $this->assertStringContainsString(
            "SESSION_COOKIE={$firstName}-session\n",
            $haystack,
        );

        $this->assertStringContainsString("APP_ENV=production\nAPP_KEY=", $haystack);
        $this->assertStringContainsString("APP_DEBUG=false\n", $haystack);

        $environment = [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_FOLDER' => $second,
            'JOURNAL_REPLACE' => 'yes',
        ];

        $again = $this->install($docker, $environment, hasFolder: false);

        $this->assertTrue($again->hasSucceeded(), $again->errorOutput);
        $this->assertSame($firstName, $this->composeNameOf($first));
        $this->assertFileExists($first.'/.env');
    }

    public function test_the_build_bar_counts_downloads_for_a_fifth_and_the_planned_build_steps_for_the_rest_below_100(): void
    {
        $halfBuilt = implode("\n", [
            ' Image postgres:18 Pulling ',
            ' Image redis:8 Pulling ',
            ' Image postgres:18 Pulled ',
            ' Image redis:8 Pulled ',
            '#5 [app php 1/4] FROM x',
            '#5 DONE 0.1s',
            '#6 [app php 2/4] RUN a',
            '#6 DONE 2s',
            '#7 [web 1/2] FROM caddy',
            '#7 CACHED',
            '#8 [app php 3/4] RUN b',
        ]);

        $this->assertSame('0', $this->buildProgressOf('', 0));
        $this->assertSame('10', $this->buildProgressOf(" Image a Pulling \n Image b Pulling \n Image a Pulled ", 0));
        $this->assertSame('60', $this->buildProgressOf($halfBuilt, 0));
        $this->assertSame('24', $this->buildProgressOf($halfBuilt, 50));

        $actual = $this->buildProgressOf(
            $halfBuilt."\n#8 DONE 1s\n#9 [app php 4/4] RUN c\n#9 DONE 1s\n#10 [web 2/2] COPY x\n#10 DONE 0s",
            0,
        );

        $this->assertSame(
            '99',
            $actual,
        );
    }

    /**
     * The build bar's hundredths for what Docker printed, with the steps the Dockerfiles plan.
     */
    private function buildProgressOf(string $printed, int $planned): string
    {
        $log = tempnam(sys_get_temp_dir(), 'build-log');

        file_put_contents($log, $printed);

        $plannedSteps = (string) $planned;

        $process = new Process([
            'jq',
            '-R',
            '-s',
            '-r',
            '--argjson',
            'planned',
            $plannedSteps,
            '-f',
            base_path('installer/build-progress.jq'),
            $log,
        ]);

        $process->mustRun();

        unlink($log);

        return trim($process->getOutput());
    }

    public function test_the_folder_defaults_to_agent_journal_in_the_home_folder(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()], hasFolder: false);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertFileExists($docker->home.'/agent-journal/compose.yaml');
    }

    public function test_an_existing_folder_is_refused_and_left_as_it_was(): void
    {
        $docker = $this->installedDocker();

        mkdir($this->folder($docker));

        file_put_contents($this->folder($docker).'/keep.txt', 'mine');

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('JOURNAL_REPLACE=yes', $run->errorOutput);
        $this->assertSame('mine', file_get_contents($this->folder($docker).'/keep.txt'));
        $this->assertNotContains(self::COMPOSE_UP, $docker->calls());
    }

    public function test_an_existing_folder_is_replaced_with_its_containers_and_volumes_when_replacing_is_named(): void
    {
        $docker = $this->installedDocker();

        $this->writeOldInstallation($docker);

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_REPLACE' => 'yes',
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertContains(self::COMPOSE_DOWN, $docker->calls());
        $this->assertFileDoesNotExist($this->folder($docker).'/old.txt');
        $this->assertContains(self::COMPOSE_UP, $docker->calls());
    }

    public function test_the_new_journal_gets_a_compose_name_apart_from_the_one_it_replaces(): void
    {
        $docker = $this->installedDocker();

        $this->writeOldInstallation($docker);

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_REPLACE' => 'yes',
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertNotSame('journal-journal', $this->composeNameOf($this->folder($docker)));
        $this->assertDirectoryDoesNotExist($this->folder($docker).'.replaced');

        $calls = $docker->calls();
        $migrated = array_search(self::MIGRATE, $calls, true);
        $deleted = array_search(self::COMPOSE_DOWN, $calls, true);

        $this->assertGreaterThan($migrated, $deleted);
    }

    public function test_a_replacement_keeps_the_port_of_the_journal_it_replaces(): void
    {
        $docker = $this->installedDocker();
        $router = $this->folder($docker).'-router.php';

        file_put_contents($router, "<?php\nhttp_response_code(200);\n");

        $oldJournal = MockServer::start($router, []);

        $this->writeOldInstallation($docker);

        file_put_contents($this->folder($docker).'/.env', "APP_PORT=$oldJournal->port\n", FILE_APPEND);

        $run = $this->install($docker, ['JOURNAL_REPLACE' => 'yes']);

        $oldJournal->stop();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString("http://localhost:$oldJournal->port/setup", $run->output);
    }

    /**
     * The calls of the new install that can fail, each with the recording that holds such a failure and its call there.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function failingCalls(): array
    {
        return [
            'the download of the services' => [
                'compose pull --ignore-buildable',
                'pull-failed',
                'compose pull --ignore-buildable',
            ],
            'the database' => [self::MIGRATE, 'migration-failed', 'compose run --rm app php artisan migrate --force'],
        ];
    }

    #[DataProvider('failingCalls')]
    public function test_the_old_journal_comes_back_with_its_data_when_the_new_install_fails(
        string $call,
        string $recording,
        string $recordedCall,
    ): void {
        $docker = $this->installedDocker();

        $docker->respondOnceAs($this->recording($recording), $recordedCall, $call);

        $this->writeOldInstallation($docker);

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_REPLACE' => 'yes',
        ]);

        $this->assertFalse($run->hasSucceeded());
        $this->assertOldJournalRuns($docker);
    }

    public function test_the_old_journal_comes_back_when_the_install_is_stopped_with_control_c(): void
    {
        $docker = $this->installedDocker();

        $this->writeOldInstallation($docker);

        // The keys of the new journal are made after the old one was set aside; the user stops the install there.
        $docker->addExecutable(
            'base64',
            (string) file_get_contents(dirname(__DIR__).'/Fixtures/Install/stop-installer.sh'),
        );

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_REPLACE' => 'yes',
        ]);

        $this->assertFalse($run->hasSucceeded());
        $this->assertOldJournalRuns($docker);
    }

    /**
     * The programs that are sh on the systems a journal runs on: dash on Ubuntu, bash on a Mac.
     *
     * @return array<string, array{string}>
     */
    public static function shells(): array
    {
        return [
            'the sh of Ubuntu' => ['sh'],
            'the sh of a Mac' => ['bash'],
        ];
    }

    #[DataProvider('shells')]
    public function test_the_old_journal_comes_back_when_control_c_is_pressed_again_while_it_is_put_back(
        string $shell,
    ): void {
        $docker = $this->installedDocker();

        $this->writeOldInstallation($docker);

        // The old journal is moved aside and back, and the user stops the installer at both moves.
        $docker->addExecutable(
            'mv',
            (string) file_get_contents(dirname(__DIR__).'/Fixtures/Install/stop-installer.sh'),
        );

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_REPLACE' => 'yes',
        ], shell: $shell);

        $this->assertFalse($run->hasSucceeded());
        $this->assertOldJournalRuns($docker);
    }

    public function test_a_replacement_that_was_cut_off_puts_the_old_journal_back_at_the_next_run(): void
    {
        $docker = $this->installedDocker();
        $folder = $this->folder($docker);

        $this->writeOldInstallation($docker);

        rename($folder, "{$folder}.replaced");
        mkdir($folder);

        file_put_contents("{$folder}/compose.yaml", "services: {}\n");

        file_put_contents(
            "{$folder}/.env",
            "COMPOSE_PROJECT_NAME=journal-journal-2\nJOURNAL_REPOSITORY=https://github.com/jessegall/agent-journal\n",
        );

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertStringContainsString('JOURNAL_REPLACE=yes', $run->errorOutput);
        $this->assertOldJournalRuns($docker);
    }

    public function test_an_unfinished_install_goes_on_with_its_settings_and_takes_the_new_files(): void
    {
        $docker = $this->installedDocker();
        $folder = $this->folder($docker);

        mkdir($folder);

        $port = (string) $this->freePort();

        file_put_contents("{$folder}/compose.yaml", "services: {}\n");

        file_put_contents(
            "{$folder}/.env",
            "COMPOSE_PROJECT_NAME=journal-journal\nJOURNAL_REPOSITORY=https://github.com/jessegall/agent-journal\nAPP_PORT={$port}\nKEPT=yes\n",
        );

        $run = $this->install($docker, ['APP_PORT' => $port]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertNotContains(self::COMPOSE_DOWN, $docker->calls());
        $this->assertStringContainsString('KEPT=yes', (string) file_get_contents("{$folder}/.env"));
        $this->assertFileEquals(dirname(__DIR__, 2).'/compose.yaml', "{$folder}/compose.yaml");

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{40}$/',
            trim((string) file_get_contents("{$folder}/.installed-commit")),
        );
    }

    public function test_a_server_install_listens_on_the_server_address_without_the_system_bridge(): void
    {
        $docker = $this->installedDocker();
        $host = gethostbyname(gethostname());
        $port = (string) $this->freePort();

        $run = $this->install($docker, [
            'APP_PORT' => $port,
            'JOURNAL_HOST' => $host,
            'JOURNAL_SYSTEM_BRIDGE' => 'on',
        ]);

        $settings = (string) file_get_contents($this->folder($docker).'/.env');

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString("APP_URL=http://{$host}:{$port}", $settings);
        $this->assertStringContainsString('APP_BIND=0.0.0.0', $settings);
        $this->assertStringContainsString('JOURNAL_ON_SERVER=yes', $settings);
        $this->assertStringContainsString('JOURNAL_SYSTEM_BRIDGE=off', $settings);
        $this->assertStringContainsString('REVERB_ALLOWED_ORIGINS=*', $settings);
        $this->assertStringContainsString("http://{$host}:{$port}/setup", $run->output);
    }

    public function test_every_file_of_the_release_is_readable_and_the_folder_and_its_settings_stay_private(): void
    {
        $docker = $this->installedDocker();
        $port = (string) $this->freePort();

        $run = $this->install($docker, ['APP_PORT' => $port]);
        $folder = $this->folder($docker);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame([], $this->wrongModesIn($folder, $this->repositoryOf($docker)->publishedFiles()));
        $this->assertSame(0700, fileperms($folder) & 0777);
        $this->assertSame(0600, fileperms("{$folder}/.env") & 0777);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_a_server_install_that_serves_its_domain_uses_ipv6_when_docker_supports_it(bool $hasIpv6): void
    {
        $docker = $this->installedDocker();
        $host = gethostbyname(gethostname());
        $port = (string) $this->freePort();

        if ($hasIpv6) {
            $docker->respond(['network', 'create', '--label', '@ANY@', '--ipv6', '@ANY@'], "ipv6-check\n");
            $docker->respond(['network', 'rm', 'ipv6-check'], "ipv6-check\n");
        } else {
            $docker->respond(['network', 'create', '--label', '@ANY@', '--ipv6', '@ANY@'], exit: 1);
        }

        $environment = [
            'APP_PORT' => $port,
            'JOURNAL_HOST' => $host,
            'JOURNAL_REACH' => 'served',
            'JOURNAL_DOMAIN' => 'journal.example.com',
        ];

        $run = $this->install($docker, $environment);
        $settings = (string) file_get_contents($this->folder($docker).'/.env');

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('APP_URL=https://journal.example.com', $settings);
        $this->assertStringContainsString('JOURNAL_DOMAIN=journal.example.com', $settings);
        $this->assertStringContainsString('APP_BIND=127.0.0.1', $settings);
        $this->assertStringContainsString('COMPOSE_FILE=compose.yaml:compose.domain.yaml', $settings);
        $this->assertStringContainsString($hasIpv6 ? "JOURNAL_WEB_IPV6=true\n" : "JOURNAL_WEB_IPV6=false\n", $settings);
        $this->assertSame($hasIpv6, in_array('network rm ipv6-check', $docker->calls(), true));

        $code = $this->settings($docker)['JOURNAL_SETUP_CODE'];

        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $code);
        $this->assertStringContainsString("https://journal.example.com/setup/open/{$code}", $run->output);
    }

    public function test_a_server_behind_its_owners_proxy_is_reached_at_the_domain_on_the_journals_port(): void
    {
        $docker = $this->installedDocker();
        $host = gethostbyname(gethostname());
        $port = (string) $this->freePort();

        $environment = [
            'APP_PORT' => $port,
            'JOURNAL_HOST' => $host,
            'JOURNAL_REACH' => 'proxy',
            'JOURNAL_DOMAIN' => 'journal.example.com',
        ];

        $run = $this->install($docker, $environment);
        $settings = (string) file_get_contents($this->folder($docker).'/.env');

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('APP_URL=https://journal.example.com', $settings);
        $this->assertStringNotContainsString('compose.domain.yaml', $settings);
        $this->assertStringNotContainsString('JOURNAL_WEB_IPV6', $settings);
        $this->assertStringNotContainsString('JOURNAL_PLAY_PORT', $settings);
    }

    public function test_play_at_the_journals_own_domain_is_refused_before_anything_is_written(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_DOMAIN' => 'journal.example.com',
            'JOURNAL_PLAY_DOMAIN' => 'Journal.Example.com',
        ]);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString($this->terminalText('install.play_domain'), $run->errorOutput);
        $this->assertDirectoryDoesNotExist($this->folder($docker));
    }

    public function test_a_server_address_that_points_elsewhere_is_refused_before_anything_is_written(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_HOST' => '203.0.113.9',
        ]);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('203.0.113.9', $run->errorOutput);
        $this->assertDirectoryDoesNotExist($this->folder($docker));
    }

    public function test_a_folder_of_another_compose_application_is_never_replaced(): void
    {
        $docker = $this->installedDocker();
        $folder = $this->folder($docker);

        mkdir($folder);

        file_put_contents("{$folder}/compose.yaml", "services: {}\n");
        file_put_contents("{$folder}/.env", "COMPOSE_PROJECT_NAME=shop\n");

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_REPLACE' => 'yes',
        ]);

        $this->assertSame(1, $run->exitCode);
        $this->assertFileExists("{$folder}/.env");
        $this->assertNotContains(self::COMPOSE_DOWN, $docker->calls());
    }

    public function test_replacing_stops_before_it_deletes_what_agents_made_without_a_second_yes(): void
    {
        $docker = $this->docker = RecordedDocker::fromFiles([
            $this->recording('agent-storage'),
            $this->recording('installed'),
        ]);

        $this->writeOldInstallation($docker);

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_REPLACE' => 'yes',
        ]);

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('journal-journal_agent-docker-data', $run->errorOutput);
        $this->assertStringContainsString('JOURNAL_REPLACE_STORAGE=yes', $run->errorOutput);
        $this->assertNotContains(self::COMPOSE_DOWN, $docker->calls());
        $this->assertFileExists($this->folder($docker).'/old.txt');
    }

    public function test_replacing_asks_no_second_yes_for_a_journal_in_which_no_agent_worked(): void
    {
        $docker = $this->docker = RecordedDocker::fromFiles([
            $this->recording('agent-storage-unused'),
            $this->recording('installed'),
        ]);

        $this->writeOldInstallation($docker);

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_REPLACE' => 'yes',
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertContains(self::COMPOSE_DOWN, $docker->calls());
        $this->assertFileDoesNotExist($this->folder($docker).'/old.txt');
    }

    public function test_replacing_goes_on_with_the_second_yes(): void
    {
        $docker = $this->docker = RecordedDocker::fromFiles([
            $this->recording('agent-storage'),
            $this->recording('installed'),
        ]);

        $this->writeOldInstallation($docker);

        mkdir($this->folder($docker).'/projects/atlas', recursive: true);

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_REPLACE' => 'yes',
            'JOURNAL_REPLACE_STORAGE' => 'yes',
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString($this->folder($docker).'/projects', $run->errorOutput);
        $this->assertContains(self::COMPOSE_DOWN, $docker->calls());
        $this->assertFileDoesNotExist($this->folder($docker).'/old.txt');
    }

    public function test_the_first_free_port_is_taken_when_the_first_is_in_use(): void
    {
        $docker = $this->installedDocker();
        $first = $this->findTwoAdjacentPorts();

        $run = $this->install($docker, ['JOURNAL_FIRST_PORT' => (string) $first]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame((string) ($first + 1), $this->settings($docker)['APP_PORT']);
        $this->assertSame('http://localhost:'.($first + 1), $this->settings($docker)['APP_URL']);
    }

    public function test_play_on_this_machine_gets_the_first_port_nothing_listens_on(): void
    {
        $docker = $this->installedDocker();
        $first = $this->findTwoAdjacentPorts();

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort(), 'JOURNAL_FIRST_PLAY_PORT' => (string) $first]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame((string) ($first + 1), $this->settings($docker)['JOURNAL_PLAY_PORT']);
    }

    public function test_play_never_gets_the_port_of_another_journal_also_one_that_is_stopped(): void
    {
        $docker = $this->installedDocker();
        $first = $this->freePort();
        $other = "{$docker->home}/other";

        File::ensureDirectoryExists($other);
        File::put("{$other}/.env", "JOURNAL_PLAY_PORT={$first}\n");
        File::ensureDirectoryExists("{$docker->home}/.local/state/journal");
        File::put("{$docker->home}/.local/state/journal/installations", "journal-other\t{$other}\n");

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort(), 'JOURNAL_FIRST_PLAY_PORT' => (string) $first]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertNotSame((string) $first, $this->settings($docker)['JOURNAL_PLAY_PORT']);
    }

    public function test_play_that_is_set_empty_stays_off(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort(), 'JOURNAL_PLAY_PORT' => '']);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame('', $this->settings($docker)['JOURNAL_PLAY_PORT']);
    }

    public function test_a_port_that_is_named_and_in_use_is_refused_before_anything_is_written(): void
    {
        $docker = $this->installedDocker();
        $taken = $this->findTwoAdjacentPorts();

        $run = $this->install($docker, ['APP_PORT' => (string) $taken]);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('APP_PORT=', $run->errorOutput);
        $this->assertDirectoryDoesNotExist($this->folder($docker));
    }

    public function test_under_rootless_docker_the_agents_docker_runs_as_plain_docker_in_docker(): void
    {
        $docker = RecordedDocker::fromFile($this->recording('rootless'));

        $this->docker = $docker;

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);
        $settings = $this->settings($docker);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame('docker:28-dind', $settings['AGENT_DAEMON_IMAGE']);
        $this->assertSame('true', $settings['AGENT_DAEMON_PRIVILEGED']);
        $this->assertSame('/var/lib/docker', $settings['AGENT_DAEMON_DATA']);
        $this->assertSame('1000', $settings['AGENT_DAEMON_SOCKET_GROUP']);
    }

    public function test_under_rootless_docker_a_short_id_range_gets_capacity_for_a_projects_docker(): void
    {
        $docker = $this->rootlessDockerWithIds('65536');

        $run = $this->install($docker, $this->idEnvironment($docker));

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $changes = (string) file_get_contents($docker->home.'/id-changes');
        $restarts = (string) file_get_contents($docker->home.'/restarts');

        $this->assertStringContainsString('--add-subuids 165536-427679 --add-subgids 165536-427679', $changes);
        $this->assertStringContainsString('--user restart docker', $restarts);
    }

    public function test_under_rootless_docker_a_wide_enough_id_range_is_left_as_it_is(): void
    {
        $docker = $this->rootlessDockerWithIds('262144');

        $run = $this->install($docker, $this->idEnvironment($docker));

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist($docker->home.'/id-changes');
    }

    public function test_under_docker_run_by_root_the_agents_docker_keeps_its_rootless_image(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $settings = $this->settings($docker);

        $this->assertSame('docker:28-dind-rootless', $settings['AGENT_DAEMON_IMAGE']);
        $this->assertArrayNotHasKey('AGENT_DAEMON_PRIVILEGED', $settings);
    }

    public function test_the_name_given_becomes_the_journals_name_and_none_given_keeps_agent_journal(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_NAME' => self::JOURNAL_NAME,
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $quotedName = '"'.self::JOURNAL_NAME.'"';

        $this->assertSame($quotedName, $this->settings($docker)['APP_NAME']);
    }

    public function test_a_version_that_does_not_exist_is_named_and_nothing_is_installed(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, ['JOURNAL_BRANCH' => 'no-such-version']);

        $this->assertNotSame(0, $run->exitCode);
        $this->assertStringContainsString('no-such-version', $run->errorOutput);
        $this->assertStringNotContainsString('curl:', $run->errorOutput);
        $this->assertDirectoryDoesNotExist($this->folder($docker));
    }

    public function test_a_private_repository_and_package_install_with_the_sign_in_of_gh_whose_key_stays_nowhere(): void
    {
        $docker = $this->installedDocker();

        $this->repositoryOf($docker);

        $github = PrivateGithub::in($docker);

        $github->signInCommand();

        $docker->respondOnceFrom($this->recording('build-failed'), 'compose build');

        $run = $this->install($docker, ['JOURNAL_REPOSITORY' => PrivateGithub::ADDRESS]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame(PrivateGithub::ADDRESS, $this->settings($docker)['JOURNAL_REPOSITORY']);
        $this->assertTrue($github->hasBuiltWithKey());
        $this->assertFalse(PrivateGithub::isKeyIn($run->output.$run->errorOutput));
        $this->assertSame([], $github->filesWithKey());
    }

    public function test_a_private_repository_without_gh_installs_nothing_and_says_what_to_do(): void
    {
        $docker = $this->installedDocker();

        $this->repositoryOf($docker);

        PrivateGithub::in($docker);

        $run = $this->install($docker, ['JOURNAL_REPOSITORY' => PrivateGithub::ADDRESS]);

        $this->assertNotSame(0, $run->exitCode);
        $this->assertStringContainsString('gh auth login', $run->errorOutput);
        $this->assertDirectoryDoesNotExist($this->folder($docker));
    }

    public function test_nothing_is_installed_when_docker_is_missing(): void
    {
        $docker = RecordedDocker::missing();

        $this->docker = $docker;

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('Docker', $run->errorOutput);
        $this->assertDirectoryDoesNotExist($this->folder($docker));
    }

    public function test_nothing_is_installed_when_the_docker_daemon_is_stopped(): void
    {
        $docker = RecordedDocker::fromFile($this->recording('daemon-stopped'));

        $this->docker = $docker;

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertSame(1, $run->exitCode);
        $this->assertSame([self::DOCKER_VERSION_LOOK], $docker->calls());
        $this->assertDirectoryDoesNotExist($this->folder($docker));
    }

    public function test_a_download_that_cannot_reach_the_download_server_says_so(): void
    {
        $docker = RecordedDocker::fromFiles([$this->recording('pull-failed'), $this->recording('installed')]);

        $this->docker = $docker;

        $closedAddress = 'http://127.0.0.1:'.$this->freePort().'/';

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_DOWNLOAD_SERVER' => $closedAddress,
        ]);

        $this->assertSame(1, $run->exitCode);

        $this->assertStringContainsString(
            $this->terminalText('install.download_server_unreachable'),
            $run->errorOutput,
        );
    }

    public function test_a_download_that_stops_while_the_server_responds_says_it_did_not_finish(): void
    {
        $docker = RecordedDocker::fromFiles([$this->recording('pull-failed'), $this->recording('installed')]);

        $this->docker = $docker;

        $respondingAddress = $this->repositoryOf($docker)->address();

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_DOWNLOAD_SERVER' => $respondingAddress,
        ]);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString($this->terminalText('install.download_unfinished'), $run->errorOutput);
    }

    public function test_the_written_settings_hold_every_key_and_stay_private(): void
    {
        $docker = $this->installedDocker();
        $port = $this->freePort();

        $run = $this->install($docker, ['APP_PORT' => (string) $port]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $settings = $this->settings($docker);

        $this->assertMatchesRegularExpression('/^base64:[A-Za-z0-9+\/]{43}=$/', $settings['APP_KEY']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}$/', $settings['REVERB_APP_ID']);
        $this->assertSame($this->clusterWebsocketKey(), $settings['REVERB_APP_KEY']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $settings['REVERB_APP_SECRET']);
        $this->assertSame($settings['REVERB_APP_KEY'], $settings['VITE_REVERB_APP_KEY']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $settings['DB_PASSWORD']);
        $this->assertSame((string) $port, $settings['APP_PORT']);
        $this->assertSame("http://localhost:$port", $settings['APP_URL']);
        $this->assertSame('compose.yaml', $settings['COMPOSE_FILE']);
        $this->assertSame('', $settings['LOCAL_SIGN_IN_PASSWORD']);
        $this->assertSame('', $settings['JOURNAL_SETUP_CODE']);
        $this->assertArrayNotHasKey('INTEGRATION_CREDENTIALS_KEY', $settings);

        $credentials = (string) file_get_contents($this->folder($docker).'/.credentials.env');

        $this->assertMatchesRegularExpression(
            '/^INTEGRATION_CREDENTIALS_KEY=[A-Za-z0-9+\/]{43}=$/',
            trim($credentials),
        );

        $this->assertSame('0600', $this->modeOf($this->folder($docker).'/.env'));
        $this->assertSame('0600', $this->modeOf($this->folder($docker).'/.credentials.env'));
    }

    public function test_the_installer_sizes_service_memory_from_docker_capacity(): void
    {
        $docker = $this->installedDocker();

        $docker->respondOnceFrom($this->recording('docker-memory-capacity'), 'info --format {{.MemTotal}}');
        $docker->respondOnceFrom($this->recording('docker-memory-capacity'), 'info --format {{.NCPU}}');

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $settings = $this->settings($docker);

        $this->assertSame('128m', $settings['JOURNAL_MEMORY_SMALL']);
        $this->assertSame('512m', $settings['JOURNAL_MEMORY_MEDIUM']);
        $this->assertSame('1024m', $settings['JOURNAL_MEMORY_LARGE']);
        $this->assertSame('6', $settings['JOURNAL_HOOK_WORKERS']);
        $this->assertSame('2048m', $settings['JOURNAL_BACKGROUND_MEMORY']);
        $this->assertSame('1024m', $settings['JOURNAL_PHP_WORKER_MEMORY']);
        $this->assertSame('1024m', $settings['JOURNAL_LONG_MEMORY']);
        $this->assertSame('1024m', $settings['JOURNAL_SCHEDULER_MEMORY']);
        $this->assertSame('512m', $settings['JOURNAL_CREDENTIALS_MEMORY']);
    }

    public function test_the_backups_folder_is_made_for_the_rootless_agent_daemon_before_the_services_start(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $backups = $this->folder($docker).'/backups/projects';
        $isTheDaemons = fileowner($backups) === 1000 || (fileperms($backups) & 0777) === 0777;

        $this->assertDirectoryExists($backups);
        $this->assertTrue($isTheDaemons);
    }

    public function test_the_folders_the_updater_writes_in_are_there_before_docker_could_make_them(): void
    {
        $docker = $this->installedDocker();

        $docker->cutAt(self::COMPOSE_UP);

        $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $shared = $this->folder($docker).'/storage/installation';

        $this->assertDirectoryExists("{$shared}/requests");
        $this->assertDirectoryExists("{$shared}/reports");
        $this->assertDirectoryExists("{$shared}/github-cli");
    }

    public function test_the_system_bridge_stays_off_unless_it_is_turned_on(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $settings = $this->settings($docker);

        $this->assertSame('off', $settings['JOURNAL_SYSTEM_BRIDGE']);
        $this->assertSame('', $settings['JOURNAL_BRIDGE_FOLDER']);
    }

    public function test_the_system_bridge_shares_the_home_folder_when_it_is_turned_on(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_SYSTEM_BRIDGE' => 'on',
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $settings = $this->settings($docker);

        $this->assertSame('on', $settings['JOURNAL_SYSTEM_BRIDGE']);
        $this->assertSame($docker->home, $settings['JOURNAL_BRIDGE_FOLDER']);
    }

    public function test_a_system_that_limits_user_namespaces_gets_the_profile_of_agents_docker(): void
    {
        $docker = $this->limitedDocker("#!/bin/sh\necho \"$*\" >> \"\$HOME/parsed\"\n");

        $run = $this->install($docker, $this->limitedEnvironment($docker));

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('-r', (string) file_get_contents($docker->home.'/parsed'));

        $haystack = (string) file_get_contents($docker->home.'/apparmor/journal-agent-daemon');

        $this->assertStringContainsString(
            'userns',
            $haystack,
        );

        $this->assertSame('journal-agent-daemon', $this->settings($docker)['AGENT_DAEMON_APPARMOR']);
    }

    public function test_nothing_is_installed_when_the_system_refuses_the_profile(): void
    {
        $docker = $this->limitedDocker("#!/bin/sh\nexit 1\n");

        $run = $this->install($docker, $this->limitedEnvironment($docker));

        $this->assertSame(1, $run->exitCode);
        $this->assertFileDoesNotExist($docker->home.'/apparmor/journal-agent-daemon');
        $this->assertDirectoryDoesNotExist($this->folder($docker));
    }

    public function test_a_system_without_the_limit_names_no_profile(): void
    {
        $docker = $this->installedDocker();

        $run = $this->install($docker, [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_NAMESPACE_LIMIT' => $docker->home.'/absent',
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertArrayNotHasKey('AGENT_DAEMON_APPARMOR', $this->settings($docker));
    }

    public function test_a_second_journal_takes_an_address_range_no_network_or_route_uses(): void
    {
        $this->docker = RecordedDocker::fromFiles([$this->recording('used-networks'), $this->recording('installed')]);

        file_put_contents(
            $this->docker->home.'/bin/ip',
            "#!/bin/sh\necho 'default via 10.0.0.1 dev eth0'\necho '172.30.212.0/24 dev br-left-behind'\n",
        );

        chmod($this->docker->home.'/bin/ip', 0755);

        $run = $this->install($this->docker, ['APP_PORT' => (string) $this->freePort()]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $settings = $this->settings($this->docker);

        $this->assertSame('172.30.213.0/24', $settings['JOURNAL_DOCKER_SUBNET']);
        $this->assertSame('172.30.213.10', $settings['JOURNAL_DOCKER_JOURNAL_ADDRESS']);
    }

    /**
     * A rootless Docker whose user has the number of ids in both range files, and whose usermod and systemctl each write
     * down what they were asked.
     */
    private function rootlessDockerWithIds(string $count): RecordedDocker
    {
        $this->docker = RecordedDocker::fromFile($this->recording('rootless'));

        $user = trim((string) shell_exec('id -un'));
        $idRecorder = "#!/bin/sh\necho \"$*\" >> \"\$HOME/id-changes\"\n";
        $restartRecorder = "#!/bin/sh\necho \"$*\" >> \"\$HOME/restarts\"\n";

        file_put_contents($this->docker->home.'/subuid', "{$user}:100000:{$count}\n");
        file_put_contents($this->docker->home.'/subgid', "{$user}:100000:{$count}\n");
        file_put_contents($this->docker->home.'/bin/usermod', $idRecorder);
        file_put_contents($this->docker->home.'/bin/systemctl', $restartRecorder);

        chmod($this->docker->home.'/bin/usermod', 0755);
        chmod($this->docker->home.'/bin/systemctl', 0755);

        return $this->docker;
    }

    /**
     * The environment that names the range files of that world, and a port no other test has.
     *
     * @param  RecordedDocker  $docker
     * @return array<string, string>
     */
    private function idEnvironment(RecordedDocker $docker): array
    {
        return [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_SUBUID_FILE' => $docker->home.'/subuid',
            'JOURNAL_SUBGID_FILE' => $docker->home.'/subgid',
        ];
    }

    /**
     * A world whose system lets only known programs make user namespaces, and whose parser of profiles is the script.
     */
    private function limitedDocker(string $parser): RecordedDocker
    {
        $this->docker = RecordedDocker::fromFiles([$this->recording('apparmor-docker'), $this->recording('installed')]);

        mkdir($this->docker->home.'/apparmor');

        file_put_contents($this->docker->home.'/limit', "1\n");
        file_put_contents($this->docker->home.'/bin/apparmor_parser', $parser);

        chmod($this->docker->home.'/bin/apparmor_parser', 0755);

        return $this->docker;
    }

    /**
     * The environment that names the limit and the folder of profiles of that world.
     *
     * @param  RecordedDocker  $docker
     * @return array<string, string>
     */
    private function limitedEnvironment(RecordedDocker $docker): array
    {
        return [
            'APP_PORT' => (string) $this->freePort(),
            'JOURNAL_NAMESPACE_LIMIT' => $docker->home.'/limit',
            'JOURNAL_APPARMOR_FOLDER' => $docker->home.'/apparmor',
        ];
    }

    /**
     * Asserts that the installation made before is in its folder again with its name and data, and was started.
     */
    private function assertOldJournalRuns(RecordedDocker $docker): void
    {
        $folder = $this->folder($docker);

        $this->assertFileExists("{$folder}/old.txt");
        $this->assertDirectoryDoesNotExist("{$folder}.replaced");
        $this->assertSame('journal-journal', $this->composeNameOf($folder));

        $composeCalls = array_filter($docker->calls(), str_starts_with(?, 'compose '));

        $this->assertSame(self::COMPOSE_UP, array_last($composeCalls));
    }

    /**
     * The key of the live updates the chart of a cluster sets.
     */
    private function clusterWebsocketKey(): string
    {
        $chart = (string) file_get_contents(dirname(__DIR__, 2).'/installer/helm/journal/templates/environment.yaml');

        return Str::of($chart)->match('/REVERB_APP_KEY: (\S+)/')->toString();
    }

    /**
     * Whether the call has Compose build.
     */
    private function isBuild(string $call): bool
    {
        return str_starts_with($call, self::COMPOSE_BUILD);
    }

    /**
     * Puts an installation where the new one goes, with a file that marks it.
     */
    private function writeOldInstallation(RecordedDocker $docker): void
    {
        mkdir($this->folder($docker));

        file_put_contents($this->folder($docker).'/compose.yaml', "services: {}\n");
        file_put_contents($this->folder($docker).'/.env', "COMPOSE_PROJECT_NAME=journal-journal\n");
        file_put_contents($this->folder($docker).'/.installed-commit', str_repeat('a', 40)."\n");
        file_put_contents($this->folder($docker).'/old.txt', 'old');
    }

    /**
     * A world whose docker answers as the installed recording says.
     */
    private function installedDocker(): RecordedDocker
    {
        $this->docker = RecordedDocker::fromFile($this->recording('installed'));

        return $this->docker;
    }

    /**
     * The path of a recording of the real docker's answers.
     */
    private function recording(string $name): string
    {
        return dirname(__DIR__)."/Recordings/Docker/$name.json";
    }

    /**
     * Runs install.sh in the world, installing from a repository folder holding the branch's tarball.
     *
     * @param  RecordedDocker  $docker
     * @param  array<string, string>  $environment
     * @param  bool  $hasFolder
     * @param  string  $shell
     * @return ShellRun
     */
    private function install(
        RecordedDocker $docker,
        array $environment,
        bool $hasFolder = true,
        string $shell = 'sh',
    ): ShellRun {
        $given = [
            'JOURNAL_REPOSITORY' => $this->repositoryOf($docker)->address(),
            'JOURNAL_BRANCH' => 'version-6',
        ];

        if ($hasFolder) {
            $given['JOURNAL_FOLDER'] = $this->folder($docker);
        }

        return $docker->run(dirname(__DIR__, 2).'/install.sh', $environment + $given, $shell);
    }

    /**
     * The repository the installs of one test download from, built at the first install.
     */
    private function repositoryOf(RecordedDocker $docker): ReleaseRepository
    {
        $this->repository ??= $this->repositoryFor($docker);

        return $this->repository;
    }

    /**
     * Publishes a release that names a digest for every image.
     */
    private function releaseNamingItsImages(RecordedDocker $docker): void
    {
        $repository = $this->repositoryOf($docker);

        $this->nameReleaseImages($repository, $docker->home, dirname(__DIR__, 2).'/compose.yaml');
        $repository->publish();
    }

    /**
     * Builds a repository folder with the branch tarball the way GitHub serves it.
     */
    private function repositoryFor(RecordedDocker $docker): ReleaseRepository
    {
        $repository = new ReleaseRepository($docker->home);

        $repository->addProjectFiles([
            '.env.example',
            '.docker/agent',
            'compose.yaml',
            'scripts/lib',
            'installer',
            'resources/terminal/lib/texts.sh',
            'resources/terminal/texts.tsv',
            'update.sh',
        ])->publish();

        return $repository;
    }

    /**
     * The folder the journal is installed in.
     */
    private function folder(RecordedDocker $docker): string
    {
        return $docker->home.'/journal';
    }

    /**
     * The settings of the installed .env, by name.
     *
     * @param  RecordedDocker  $docker
     * @return array<string, string>
     */
    private function settings(RecordedDocker $docker): array
    {
        $settings = [];

        foreach (explode("\n", (string) file_get_contents($this->folder($docker).'/.env')) as $line) {
            if (preg_match('/^([A-Z_]+)=(.*)$/', $line, $found) === 1) {
                $settings[$found[1]] = $found[2];
            }
        }

        return $settings;
    }

    /**
     * The file's permissions as four octal digits.
     */
    private function modeOf(string $path): string
    {
        return substr(sprintf('%o', fileperms($path)), -4);
    }

    /**
     * A port nothing listens on.
     */
    private function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr((string) stream_socket_get_name($socket, false), ':'), 1);

        fclose($socket);

        return $port;
    }

    /**
     * Listens on a port whose next one is free, and gives that port.
     */
    private function findTwoAdjacentPorts(): int
    {
        do {
            $port = $this->freePort();
            $next = @stream_socket_server('tcp://127.0.0.1:'.($port + 1));
        } while ($next === false);

        fclose($next);

        $taken = stream_socket_server('tcp://127.0.0.1:'.$port);

        $this->listeners[] = $taken;

        return $port;
    }

    /**
     * The Compose name the installation in the folder was given.
     */
    private function composeNameOf(string $folder): string
    {
        $settings = (string) file_get_contents($folder.'/.env');

        return Str::of($settings)->match('/^COMPOSE_PROJECT_NAME=(.+)$/m')->toString();
    }

    /**
     * The installed files of the release that someone other than their owner cannot read, or that lost their program
     * mode, each as "path mode".
     *
     * @param  string  $folder
     * @param  array<string, bool>  $published
     * @return list<string>
     */
    private function wrongModesIn(string $folder, array $published): array
    {
        $wrong = [];

        foreach ($published as $path => $isProgram) {
            $mode = fileperms("{$folder}/{$path}") & 0777;
            $isReadable = ($mode & self::READABLE_BY_OTHERS) === self::READABLE_BY_OTHERS;
            $keepsProgram = ! $isProgram || ($mode & self::RUNNABLE_BY_OWNER) === self::RUNNABLE_BY_OWNER;

            if (! $isReadable || ! $keepsProgram) {
                $wrong[] = sprintf('%s %o', $path, $mode);
            }
        }

        return $wrong;
    }
}
