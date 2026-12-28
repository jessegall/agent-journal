<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The host updater, run for one round for real in a shell against an installation whose update.sh only notes that it
 * ran and moves the installed commit.
 */
#[TestSubject('scripts/updater.sh')]
final class UpdaterScriptTest extends EngineTestCase
{
    private const string INSTALLED = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const string NEWEST = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    /**
     * A commit pushed after the newest one known.
     */
    private const string LATER = 'cccccccccccccccccccccccccccccccccccccccc';

    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_an_update_request_from_the_journal_runs_once_and_is_recorded(): void
    {
        $folder = $this->installation();

        touch("{$folder}/storage/installation/updates/request");

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileExists("{$folder}/ran");
        $this->assertFileDoesNotExist("{$folder}/storage/installation/updates/request");

        $haystack = (string) file_get_contents("{$folder}/storage/installation/updates/status");

        $this->assertStringContainsString(
            'result=updated',
            $haystack,
        );
    }

    public function test_a_request_made_while_an_update_runs_starts_no_second_update(): void
    {
        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/updates";

        file_put_contents("{$folder}/update.sh", "touch {$updates}/request\necho ran >> ran\n");

        touch("{$updates}/request");

        $this->round();
        $this->round();

        $this->assertSame(['ran'], file("{$folder}/ran", FILE_IGNORE_NEW_LINES));
        $this->assertFileDoesNotExist("{$updates}/request");
    }

    public function test_a_running_update_keeps_its_heartbeat_and_notifies_the_journal_when_it_starts_and_ends(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();

        touch("{$folder}/storage/installation/updates/request");

        $this->round();

        $status = (string) file_get_contents("{$folder}/storage/installation/updates/status");
        $reports = array_keys($this->world()->calls(), 'compose exec -T app php artisan journal:update-reported', true);

        $this->assertMatchesRegularExpression('/^beat=\d+$/m', $status);
        $this->assertGreaterThanOrEqual(2, count($reports));
    }

    public function test_a_running_update_reports_its_step_and_a_finished_one_its_finish(): void
    {
        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/updates";

        $update = "mkdir -p .update/lock\necho 'swap to ".self::NEWEST."' > .update/lock/phase\nsleep 2\n"
            ."cp {$updates}/status seen\necho ".self::NEWEST." > .installed-commit\n";

        file_put_contents("{$folder}/update.sh", $update);

        touch("{$updates}/request");

        $this->round();

        $seen = (string) file_get_contents("{$folder}/seen");
        $status = (string) file_get_contents("{$updates}/status");

        $this->assertStringContainsString('running=yes', $seen);
        $this->assertStringContainsString('step=build', $seen);
        $this->assertMatchesRegularExpression('/^target='.self::NEWEST.'$/m', $seen);
        $this->assertMatchesRegularExpression('/^started=\d+$/m', $seen);
        $this->assertStringContainsString('result=updated', $status);
        $this->assertMatchesRegularExpression('/^finished=\d+$/m', $status);
        $this->assertStringNotContainsString('step=', $status);
        $this->assertStringContainsString('target='.self::NEWEST, $status);
    }

    public function test_an_update_clears_the_build_cache_only_when_the_setting_says_so(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();

        touch("{$folder}/storage/installation/updates/request");

        file_put_contents("{$folder}/storage/installation/updates/build-cache", "keep\n");

        $this->round();

        $callsAfterKeep = $this->docker->calls();

        touch("{$folder}/storage/installation/updates/request");

        file_put_contents("{$folder}/storage/installation/updates/build-cache", "clear\n");

        $this->round();

        $this->assertNotContains('builder prune -af', $callsAfterKeep);
        $this->assertContains('builder prune -af', $this->docker->calls());
    }

    public function test_a_factory_reset_removes_the_services_with_their_data_and_starts_them_anew_on_an_empty_database(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/factory-reset.json');

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/updates";

        touch("{$updates}/factory-reset");
        touch("{$updates}/request");
        File::ensureDirectoryExists("{$folder}/.update/work");
        File::put("{$folder}/.update/work/dump", "{$folder}/backups/cut-off.sql.gz");

        $run = $this->round();

        $calls = $this->docker->calls();
        $removed = array_search('compose down --volumes --remove-orphans', $calls, true);
        $migrated = array_search('compose exec -T app php artisan migrate --force', $calls, true);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertIsInt($removed);
        $this->assertIsInt($migrated);
        $this->assertLessThan($migrated, $removed);
        $this->assertContains('compose up -d --no-build', $calls);
        $this->assertFileDoesNotExist("{$updates}/factory-reset");
        $this->assertFileDoesNotExist("{$updates}/request");
        $this->assertFileDoesNotExist("{$folder}/ran");
        $this->assertDirectoryDoesNotExist("{$folder}/.update/lock");
        $this->assertFileDoesNotExist("{$folder}/.update/work/dump");
    }

    public function test_a_factory_reset_waits_until_an_update_run_by_hand_is_done(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/factory-reset.json');

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/updates";

        $this->holdUpdateLock($folder);

        touch("{$updates}/factory-reset");

        $this->round();

        $this->assertNotContains('compose down --volumes --remove-orphans', $this->docker->calls());
        $this->assertFileExists("{$updates}/factory-reset");

        new Filesystem()->deleteDirectory("{$folder}/.update/lock");

        $this->round();

        $this->assertContains('compose down --volumes --remove-orphans', $this->docker->calls());
        $this->assertFileDoesNotExist("{$updates}/factory-reset");
    }

    public function test_an_uninstall_waits_until_an_update_run_by_hand_is_done(): void
    {
        $this->docker = self::dockerOfUninstall('uninstall-shared');

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/updates";

        $this->holdUpdateLock($folder);

        file_put_contents("{$updates}/uninstall", "no\n");

        $this->round();

        $this->assertNotContains('compose down --volumes --remove-orphans --rmi local', $this->docker->calls());
        $this->assertFileExists("{$updates}/uninstall");

        new Filesystem()->deleteDirectory("{$folder}/.update/lock");

        $this->round();

        $this->assertContains('compose down --volumes --remove-orphans --rmi local', $this->docker->calls());
        $this->assertDirectoryDoesNotExist($folder);
    }

    #[TestWith(['factory-reset.sh'], 'a factory reset')]
    #[TestWith(['uninstall.sh'], 'an uninstall')]
    public function test_a_removal_started_while_an_update_holds_the_lock_removes_nothing(string $script): void
    {
        $folder = $this->installation();
        $start = "{$this->world()->home}/remove.sh";

        $this->holdUpdateLock($folder);

        file_put_contents($start, "exec sh {$folder}/scripts/{$script}\n");

        $run = $this->world()->run($start);

        $this->assertSame(3, $run->exitCode, $run->errorOutput);
        $this->assertSame([], $this->world()->calls());
        $this->assertFileExists("{$folder}/.update/lock/pid");
    }

    public function test_an_uninstall_removes_the_services_with_their_data_and_the_folder_and_keeps_docker(): void
    {
        $this->docker = self::dockerOfUninstall('uninstall-shared');

        $folder = $this->installation();
        $apt = $this->dockerPackages();

        file_put_contents("{$folder}/storage/installation/updates/uninstall", "no\n");

        $this->round();

        $this->assertContains('compose down --volumes --remove-orphans --rmi local', $this->docker->calls());
        $this->assertDirectoryDoesNotExist($folder);
        $this->assertFileDoesNotExist($apt);
    }

    public function test_a_user_who_is_not_root_gets_the_folder_handed_over_before_it_is_removed(): void
    {
        $recordings = dirname(__DIR__).'/Recordings/Docker';

        $this->docker = RecordedDocker::fromFiles([
            "{$recordings}/uninstall-as-user.json",
            "{$recordings}/uninstall-shared.json",
            "{$recordings}/uninstall-alone.json",
        ]);

        $folder = $this->installation();
        $handover = 'compose run --rm --no-deps -T --volume %s:/installation --entrypoint chown app -R 501:501 /installation';
        $recorded = sprintf($handover, '/home/tester/agent-journal');
        $handed = sprintf($handover, (string) realpath($folder));

        $this->docker->respondAs("{$recordings}/uninstall-as-user.json", $recorded, $handed);

        $this->docker->addExecutable('id', "#!/bin/sh\necho 501\n");

        file_put_contents("{$folder}/storage/installation/updates/uninstall", "no\n");

        $this->round();

        $calls = $this->docker->calls();
        $removal = array_search('compose down --volumes --remove-orphans --rmi local', $calls, true);

        $this->assertSame(['compose stop', $handed], array_slice($calls, $removal - 2, 2));
        $this->assertDirectoryDoesNotExist($folder);
    }

    public function test_an_uninstall_with_docker_removes_docker_when_it_holds_nothing_but_the_journal(): void
    {
        $this->docker = self::dockerOfUninstall();

        $folder = $this->installation();
        $apt = $this->dockerPackages();

        file_put_contents("{$folder}/storage/installation/updates/uninstall", "yes\n");

        $this->round();

        $this->assertDirectoryDoesNotExist($folder);

        $haystack = (string) file_get_contents($apt);

        $this->assertStringContainsString(
            'purge -y docker-ce* docker-*-plugin containerd.io',
            $haystack,
        );
    }

    public function test_docker_is_kept_when_it_holds_something_else_by_the_time_it_would_go(): void
    {
        $this->docker = self::dockerOfUninstall('uninstall-other-image');

        $folder = $this->installation();
        $apt = $this->dockerPackages();
        $script = "{$this->docker->home}/uninstall-all.sh";

        file_put_contents($script, "exec sh {$folder}/scripts/uninstall.sh yes\n");

        $this->docker->run($script);

        $this->assertDirectoryDoesNotExist($folder);
        $this->assertFileDoesNotExist($apt);
    }

    #[TestWith(['uninstall-other-image'], 'an image of no project')]
    #[TestWith(['uninstall-other-volume'], 'a volume of no project')]
    #[TestWith(['image-list-failed'], 'images that cannot be listed')]
    #[TestWith(['uninstall-shared'], 'a container of another project')]
    public function test_docker_is_kept_and_not_offered_while_it_may_hold_more_than_the_journal(string $recording): void
    {
        $this->docker = self::dockerOfUninstall($recording);

        $folder = $this->installation();
        $apt = $this->dockerPackages();
        $updates = "{$folder}/storage/installation/updates";

        $this->round();

        $this->assertSame("no\n", file_get_contents("{$updates}/docker-alone"));

        file_put_contents("{$updates}/uninstall", "yes\n");

        $this->round();

        $this->assertDirectoryDoesNotExist($folder);
        $this->assertFileDoesNotExist($apt);
    }

    public function test_a_newer_commit_is_installed_by_itself_when_updating_automatically_is_on(): void
    {
        $folder = $this->installation();

        $this->knowNewest($folder);

        file_put_contents("{$folder}/storage/installation/updates/auto", "on\n");

        $this->round();

        $this->assertFileExists("{$folder}/ran");
        $this->assertSame(self::NEWEST, trim((string) file_get_contents("{$folder}/.installed-commit")));
    }

    public function test_updating_automatically_waits_an_hour_after_the_last_update(): void
    {
        $folder = $this->installation();

        $this->knowNewest($folder);

        file_put_contents("{$folder}/storage/installation/updates/auto", "on\n");
        file_put_contents("{$folder}/storage/installation/updates/status", 'finished='.(time() - 600)."\n");

        $this->round();

        $this->assertFileDoesNotExist("{$folder}/ran");
    }

    #[TestWith([self::NEWEST, 7200, false, false], 'the newest commit failed hours ago')]
    #[TestWith([self::NEWEST, 90000, false, true], 'the newest commit failed a day ago')]
    #[TestWith([self::LATER, 7200, false, true], 'another commit failed')]
    #[TestWith([self::NEWEST, 7200, true, true], 'an update is asked for')]
    public function test_updating_automatically_leaves_a_commit_that_failed_alone_for_a_day(
        string $target,
        int $secondsAgo,
        bool $isRequested,
        bool $isRun,
    ): void {
        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/updates";

        $this->knowNewest($folder);

        file_put_contents("{$updates}/auto", "on\n");
        file_put_contents("{$updates}/status", "result=failed\ntarget={$target}\nfinished=".(time() - $secondsAgo)."\n");

        if ($isRequested) {
            touch("{$updates}/request");
        }

        $this->round();

        $this->assertSame($isRun, file_exists("{$folder}/ran"));
    }

    public function test_the_newest_commit_is_looked_up_again_after_a_minute_and_the_journal_is_notified(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();

        $this->knowNewest($folder);

        $this->recordGitReply('0042'.self::LATER.' refs/heads/version-6'."\n0000");

        file_put_contents("{$folder}/storage/installation/updates/checked", (time() - 61)."\n");

        $this->round();

        $this->assertStringContainsString('newest='.self::LATER, $this->statusOf($folder));
        $this->assertContains('compose exec -T app php artisan journal:update-reported', $this->world()->calls());
    }

    public function test_another_branch_that_starts_the_same_is_not_taken_for_the_journals_own(): void
    {
        $folder = $this->installation();

        $this->recordGitReply('0047'.self::LATER.' refs/heads/version-6-try'."\n0000");

        $this->round();

        $this->assertStringNotContainsString(self::LATER, $this->statusOf($folder));
    }

    public function test_the_newest_commit_known_stays_while_github_does_not_answer(): void
    {
        $folder = $this->installation();

        $this->knowNewest($folder);

        file_put_contents("{$folder}/storage/installation/updates/checked", "0\n");

        $this->round();

        $this->assertStringContainsString('newest='.self::NEWEST, $this->statusOf($folder));
    }

    public function test_the_newest_commit_of_a_private_repository_is_read_with_the_key_of_the_journal(): void
    {
        $folder = $this->installation();
        $github = PrivateGithub::in($this->world());

        file_put_contents("{$folder}/.env", 'JOURNAL_REPOSITORY='.PrivateGithub::ADDRESS."\n");

        $github->replyWith('0042'.self::NEWEST.' refs/heads/version-6'."\n0000");

        $this->round();

        $this->assertStringNotContainsString(self::NEWEST, $this->statusOf($folder));

        file_put_contents("{$folder}/storage/installation/updates/checked", "0\n");

        $github->connectJournal();

        $run = $this->round();

        $this->assertStringContainsString('newest='.self::NEWEST, $this->statusOf($folder));
        $this->assertFalse(PrivateGithub::isKeyIn($run->output.$run->errorOutput));
        $this->assertSame([], $github->filesWithKey());
    }

    public function test_a_newer_commit_only_shows_while_updating_automatically_is_off(): void
    {
        $folder = $this->installation();

        $this->knowNewest($folder);

        $this->round();

        $this->assertFileDoesNotExist("{$folder}/ran");

        $needle = 'newest='.self::NEWEST;
        $haystack = (string) file_get_contents("{$folder}/storage/installation/updates/status");

        $this->assertStringContainsString(
            $needle,
            $haystack,
        );
    }

    public function test_a_round_reports_each_container_what_it_uses_the_end_of_its_log_and_every_other_journal(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/services-reported.json');

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/updates";

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['/journal-fake-app-1', '/journal-fake-web-1'], $this->containerNames("{$updates}/services"));
        $this->assertStringContainsString('/up', (string) file_get_contents("{$updates}/logs/journal-fake-app-1"));
        $this->assertFileExists("{$updates}/logs/journal-fake-web-1");

        $haystack = (string) file_get_contents("{$updates}/usage");

        $this->assertStringContainsString(
            "journal-fake-app-1\t13.02%\t356MiB / 13.7GiB",
            $haystack,
        );

        $this->assertStringNotContainsString('webshop-tests-1', $haystack);
        $this->assertStringEqualsFile("{$updates}/outside-usage", "webshop-tests-1\t268.40%\t1.2GiB / 13.7GiB\n");

        $this->assertFileExists("{$updates}/reported");
        $this->assertStringEqualsFile("{$updates}/second-journals", "journal-copy\t/projects/journal-copy\t6 hours ago\n");
    }

    public function test_a_round_reports_whose_sign_ins_programs_keep_here_and_notifies_the_journal_of_a_change(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/services-reported.json');

        $folder = $this->installation();

        $this->keepTunlerSignIn($folder);

        $notices = fn (): int => count(array_filter(
            $this->docker->calls(),
            str_contains(?, 'journal:update-reported'),
        ));

        $this->round();

        $before = $notices();

        $this->assertStringEqualsFile("{$folder}/storage/installation/updates/sign-ins", "tunler\t1\tada\ta.example\n");

        $this->round();

        $this->assertSame($before, $notices());
    }

    #[TestWith(['2147483648', true])]
    #[TestWith(['134217728', false], 'less than the agents use now')]
    #[TestWith(['all of it', false], 'no number')]
    public function test_a_round_gives_the_agents_docker_the_memory_the_journal_chose(string $bytes, bool $isGiven): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/agents-limited.json');

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/updates";

        file_put_contents("{$updates}/agent-memory", $bytes.PHP_EOL);

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $given = array_filter(
            $this->docker->calls(),
            str_contains(?, "update --memory {$bytes} --memory-swap {$bytes}"),
        );

        $this->assertSame($isGiven, $given !== []);
    }

    public function test_a_round_without_docker_keeps_no_report(): void
    {
        $folder = $this->installation();

        $this->round();

        $this->assertFileDoesNotExist("{$folder}/storage/installation/updates/reported");
    }

    /**
     * The name of each container the services file holds, in its order.
     *
     * @param  string  $path
     * @return list<string>
     */
    private function containerNames(string $path): array
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        return array_map(self::firstField(...), $lines === false ? [] : $lines);
    }

    /**
     * The first tab-separated field of the line.
     */
    private static function firstField(string $line): string
    {
        return explode("\t", $line)[0];
    }

    /**
     * Runs one round of the updater of the installation.
     */
    private function round(): ShellRun
    {
        $docker = $this->world();

        return $docker->run("{$docker->home}/journal/scripts/updater.sh", ['UPDATER_ROUND' => 'once']);
    }

    /**
     * A Docker that holds nothing but the journal, or what the named recordings put beside it.
     */
    private static function dockerOfUninstall(string ...$recordings): RecordedDocker
    {
        $paths = array_map(
            static fn (string $name): string => dirname(__DIR__)."/Recordings/Docker/{$name}.json",
            [...array_values($recordings), 'uninstall-alone'],
        );

        return RecordedDocker::fromFiles($paths);
    }

    /**
     * An installation with the updater, an installed commit and an update.sh that notes it ran.
     */
    private function installation(): string
    {
        $folder = "{$this->world()->home}/journal";

        mkdir("{$folder}/scripts", 0777, true);
        mkdir("{$folder}/storage/installation/updates", 0777, true);

        copy(dirname(__DIR__, 2).'/scripts/updater.sh', "{$folder}/scripts/updater.sh");
        copy(dirname(__DIR__, 2).'/scripts/factory-reset.sh', "{$folder}/scripts/factory-reset.sh");

        copy(dirname(__DIR__, 2).'/scripts/uninstall.sh', "{$folder}/scripts/uninstall.sh");

        new Filesystem()->copyDirectory(dirname(__DIR__, 2).'/scripts/lib', "{$folder}/scripts/lib");

        new Filesystem()->copyDirectory(dirname(__DIR__, 2).'/installer/lib', "{$folder}/installer/lib");

        file_put_contents("{$folder}/.env", "COMPOSE_PROJECT_NAME=journal-fake\nJOURNAL_REPOSITORY=http://127.0.0.1:1\n");
        file_put_contents("{$folder}/compose.yaml", "services: {}\n");

        file_put_contents("{$folder}/.installed-commit", self::INSTALLED."\n");
        file_put_contents("{$folder}/update.sh", ": > ran\necho ".self::NEWEST." > .installed-commit\n");

        return $folder;
    }

    /**
     * An update of the installation holds the lock, as the process of this test, which runs.
     */
    private function holdUpdateLock(string $folder): void
    {
        mkdir("{$folder}/.update/lock", 0777, true);

        file_put_contents("{$folder}/.update/lock/pid", (string) getmypid());
    }

    /**
     * The tunler program of the machine keeps a sign-in, and the installation has the part that knows the program.
     */
    private function keepTunlerSignIn(string $folder): void
    {
        $files = new Filesystem();
        $settings = "{$this->world()->home}/.config/tunler";

        $files->copyDirectory(base_path('domain/JournalLinks/resources'), "{$folder}/domain/JournalLinks/resources");
        $files->copyDirectory(base_path('resources/sign-ins'), "{$folder}/resources/sign-ins");

        $files->ensureDirectoryExists($settings);
        $files->put("{$settings}/config.json", '{"hosts": {"a.example": {"user": "ada", "secret": "the-secret"}}}');
    }

    /**
     * A machine whose Docker came from apt and whose administrator rights need no password; gives the file each call of
     * apt-get is noted in.
     */
    private function dockerPackages(): string
    {
        $world = $this->world();
        $calls = "{$world->home}/apt-calls";

        $world->addExecutable('dpkg', "#!/bin/sh\nexit 0\n");
        $world->addExecutable('sudo', "#!/bin/sh\n[ \"\$1\" != -n ] || shift\nexec \"\$@\"\n");
        $world->addExecutable('apt-get', "#!/bin/sh\necho \"\$*\" >> {$calls}\n");

        return $calls;
    }

    /**
     * Has GitHub reply to a look at the branch with these lines of git.
     */
    private function recordGitReply(string $reply): void
    {
        $world = $this->world();

        file_put_contents("{$world->home}/git-reply", $reply);

        $world->addExecutable('curl', "#!/bin/sh\ncat > /dev/null\ncat {$world->home}/git-reply\n");
    }

    /**
     * What the updater last wrote about the version.
     */
    private function statusOf(string $folder): string
    {
        return (string) file_get_contents("{$folder}/storage/installation/updates/status");
    }

    /**
     * The updater looked for a newer commit a moment ago and found one.
     */
    private function knowNewest(string $folder): void
    {
        file_put_contents("{$folder}/storage/installation/updates/newest", self::NEWEST."\n");
        file_put_contents("{$folder}/storage/installation/updates/checked", time()."\n");
    }

    /**
     * A shell world for the installation.
     */
    private function world(): RecordedDocker
    {
        $this->docker ??= RecordedDocker::missing();

        return $this->docker;
    }
}
