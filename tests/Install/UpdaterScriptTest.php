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

        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileExists("{$folder}/ran");
        $this->assertFileDoesNotExist("{$folder}/storage/installation/requests/request");

        $haystack = (string) file_get_contents("{$folder}/storage/installation/reports/status");

        $this->assertStringContainsString(
            'result=updated',
            $haystack,
        );
    }

    #[TestWith([0, 'Updated'])]
    #[TestWith([1, 'Update failed'])]
    public function test_the_log_of_an_update_opens_with_its_version_and_ends_with_how_it_went(int $exit, string $last): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();
        $call = 'compose exec -T app php artisan journal:update-log-reported';

        $this->knowNewest($folder);

        $this->world()->respond([...explode(' ', $call), '0']);
        $this->world()->respond([...explode(' ', $call), '1']);

        File::put("{$folder}/storage/installation/reports/last.log", "the log before\n");
        File::put("{$folder}/update.sh", "echo building\nexit {$exit}\n");
        File::put("{$folder}/storage/installation/requests/request", "yes\n");

        $this->round();

        $log = file_get_contents("{$folder}/storage/installation/reports/last.log");

        $this->assertSame("Updating to bbbbbbb\nbuilding\n{$last}\n", $log);
        $this->assertContains("{$call} 0", $this->world()->calls());
        $this->assertContains("{$call} 1", $this->world()->calls());
    }

    public function test_a_request_for_an_extension_runs_the_update_script_for_it_and_reports_it_beside_the_commit(): void
    {
        $folder = $this->installation();
        $id = '01mb0k8fad4barghyk0b5rgas3';

        file_put_contents("{$folder}/update.sh", "mkdir -p .update/extension\necho \"\$JOURNAL_EXTENSION_CHANGE\" > ran\n"
            ."echo \"\$JOURNAL_EXTENSION_CHANGE_ID\" > named\n"
            ."echo box-labels > .update/extension/subject\necho build > .update/extension/step\n"
            ."echo check > .update/extension/reason\necho yes > .update/extension/back\nexit 1\n");

        $change = '01mb0k8fad4barghyk0b5rgach';

        file_put_contents("{$folder}/storage/installation/requests/extension-request", "install {$id} {$change}\n");

        $this->round();

        $this->assertSame("{$change}\n", file_get_contents("{$folder}/named"));

        $status = (string) file_get_contents("{$folder}/storage/installation/reports/status");

        $this->assertSame("install {$id}\n", file_get_contents("{$folder}/ran"));

        $expected = [
            'change=install',
            "id={$id}",
            'subject=box-labels',
            'result=failed',
            'step=build',
            'reason=check',
            'back=yes',
        ];

        foreach ($expected as $line) {
            $this->assertStringContainsString("{$line}\n", $status);
        }

        $this->assertStringNotContainsString('target=', $status);

        $this->round();

        $this->assertStringContainsString('subject=box-labels', (string) file_get_contents("{$folder}/storage/installation/reports/status"));
    }

    #[TestWith(['01mb0k8fad4barghyk0b5rgas3', true])]
    #[TestWith(['01mb0k8fad4barghyk0b5rgaaa', false])]
    public function test_a_stop_asked_with_the_request_holds_only_for_that_change(string $stopped, bool $isSeen): void
    {
        $folder = $this->installation();
        $id = '01mb0k8fad4barghyk0b5rgas3';
        $requests = "{$folder}/storage/installation/requests";

        file_put_contents("{$folder}/update.sh", "ls .update/requests > ran\n");
        file_put_contents("{$requests}/extension-request", "install {$id} {$id}\n");
        file_put_contents("{$requests}/extension-stop", "{$stopped}\n");

        $this->round();

        $seen = explode("\n", (string) file_get_contents("{$folder}/ran"));

        $this->assertSame($isSeen, in_array('extension-stop', $seen, true));
        $this->assertContains('extension-request', $seen);
    }

    #[TestWith(['install ../../etc/passwd'])]
    #[TestWith(['remove 01mb0k8fad4barghyk0b5rgas3'])]
    #[TestWith(['install 01mb0k8fad4barghyk0b5rgas3; touch x'])]
    public function test_a_request_for_an_extension_of_another_form_runs_nothing(string $line): void
    {
        $folder = $this->installation();

        file_put_contents("{$folder}/storage/installation/requests/extension-request", "{$line}\n");

        $this->round();

        $this->assertFileDoesNotExist("{$folder}/ran");
        $this->assertFileDoesNotExist("{$folder}/x");
    }

    public function test_a_change_of_an_extension_that_was_cut_off_is_put_right_in_the_next_round(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();

        $this->world()->respond(['info']);

        file_put_contents("{$folder}/storage/installation/reports/status", "change=install\nid=01mb0k8fad4barghyk0b5rgas3\n"
            ."running=yes\nresult=running\nsubject=box-labels\n");

        File::ensureDirectoryExists("{$folder}/.update/work/change");
        File::ensureDirectoryExists("{$folder}/.update/extension");

        File::put("{$folder}/.update/extension/subject", "box-labels\n");
        File::put("{$folder}/.update/extension/ran", "yes\n");

        File::put("{$folder}/storage/installation/reports/last.log", "the build said no\n");

        file_put_contents("{$folder}/update.sh", "echo \"\$JOURNAL_EXTENSION_CHANGE\" > ran\necho put back\n"
            ."echo interrupted > .update/extension/reason\necho yes > .update/extension/back\nrm -rf .update/work\n");

        $this->round();

        $status = (string) file_get_contents("{$folder}/storage/installation/reports/status");

        $this->assertSame("recover\n", file_get_contents("{$folder}/ran"));

        $expected = [
            'change=install',
            'subject=box-labels',
            'result=failed',
            'reason=interrupted',
            'back=yes',
            'ran=yes',
        ];

        foreach ($expected as $line) {
            $this->assertStringContainsString("{$line}\n", $status);
        }

        $this->assertStringContainsString('running=no', $status);

        $log = (string) file_get_contents("{$folder}/storage/installation/reports/last.log");

        $this->assertStringContainsString("the build said no\n", $log);
        $this->assertStringContainsString("put back\n", $log);
    }

    #[TestWith([120, true])]
    #[TestWith([1, false])]
    public function test_a_change_that_has_yet_to_open_the_journal_is_tried_again_after_a_minute(int $ago, bool $isTried): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();

        $this->world()->respond(['info']);

        file_put_contents("{$folder}/storage/installation/reports/status", "change=install\nid=01mb0k8fad4barghyk0b5rgas3\n"
            ."running=no\nresult=failed\n");

        File::ensureDirectoryExists("{$folder}/.update/work/change");

        File::put("{$folder}/.update/work/change/unreleased", '');
        File::put("{$folder}/.update/recovery-tried", (time() - $ago)."\n");

        file_put_contents("{$folder}/update.sh", "echo again > ran\nexit 1\n");

        $this->round();

        $this->assertSame($isTried, File::exists("{$folder}/ran"));
    }

    #[TestWith([false, true])]
    #[TestWith([true, false])]
    public function test_a_round_recovers_an_update_that_never_ended_only_when_nothing_holds_the_lock(bool $isHeld, bool $isRecovered): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();

        $this->world()->respond(['info']);

        File::put("{$folder}/storage/installation/reports/status", "running=no\nresult=running\n");
        File::put("{$folder}/update.sh", "echo \"\$JOURNAL_EXTENSION_CHANGE\" > ran\n");

        if ($isHeld) {
            $this->holdUpdateLock($folder);
        }

        $this->round();

        $this->assertSame($isRecovered, File::exists("{$folder}/ran"));
    }

    public function test_a_round_with_nothing_cut_off_asks_docker_nothing_about_it(): void
    {
        $folder = $this->installation();

        $this->round();

        $this->assertNotContains('info', $this->world()->calls());
        $this->assertFileDoesNotExist("{$folder}/ran");
    }

    public function test_what_the_journal_has_yet_to_note_is_noted_in_a_round(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();
        $call = ['compose', 'exec', '-T', 'app', 'php', 'artisan', 'journal:keep-extension-tables', 'first', 'box'];

        $this->world()->respond(['info']);
        $this->world()->respond($call);

        File::ensureDirectoryExists("{$folder}/.update/unnoted");

        File::put("{$folder}/.update/unnoted/tables-first", implode("\n", array_slice($call, 6))."\n");
        File::put("{$folder}/.update/unnoted/tables-second", "journal:keep-extension-tables\nsecond\n");

        $this->world()->respond([...array_slice($call, 0, 7), 'second'], exit: 1);

        $this->round();

        $this->assertFileDoesNotExist("{$folder}/.update/unnoted/tables-first");
        $this->assertFileExists("{$folder}/.update/unnoted/tables-second");
    }

    public function test_a_request_made_while_an_update_runs_starts_no_second_update(): void
    {
        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/reports";

        file_put_contents("{$folder}/update.sh", "echo yes > {$folder}/storage/installation/requests/request\necho ran >> ran\n");

        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        $this->round();
        $this->round();

        $this->assertSame(['ran'], file("{$folder}/ran", FILE_IGNORE_NEW_LINES));
        $this->assertFileDoesNotExist("{$folder}/storage/installation/requests/request");
    }

    public function test_a_running_update_keeps_its_heartbeat_and_notifies_the_journal_when_it_starts_and_ends(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();

        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        $this->round();

        $status = (string) file_get_contents("{$folder}/storage/installation/reports/status");
        $reports = array_keys($this->world()->calls(), 'compose exec -T app php artisan journal:update-reported', true);

        $this->assertMatchesRegularExpression('/^beat=\d+$/m', $status);
        $this->assertGreaterThanOrEqual(2, count($reports));
    }

    public function test_a_step_that_lasts_has_its_own_start_and_the_journal_hears_of_it_again(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();
        $status = "{$folder}/storage/installation/reports/status";

        $update = "mkdir -p .update/lock\nsleep 2\necho 'migrate ' > .update/lock/phase\nsleep 3\ncp {$status} seen\n";

        file_put_contents("{$folder}/update.sh", $update);

        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        $this->round(['UPDATER_NOTICE_ROUNDS' => '1']);

        $seen = (string) file_get_contents("{$folder}/seen");
        $reports = array_keys($this->world()->calls(), 'compose exec -T app php artisan journal:update-reported', true);

        preg_match('/^started=(\d+)$/m', $seen, $started);
        preg_match('/^stepped=(\d+)$/m', $seen, $stepped);

        $this->assertGreaterThan((int) $started[1], (int) $stepped[1]);
        // The start, the step and the end make three; the others are the rounds in between.
        $this->assertGreaterThan(3, count($reports));
    }

    public function test_a_running_update_reports_its_step_and_a_finished_one_its_finish(): void
    {
        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/reports";

        $update = "mkdir -p .update/lock\necho 'swap to ".self::NEWEST."' > .update/lock/phase\nsleep 2\n"
            ."cp {$updates}/status seen\necho ".self::NEWEST." > .installed-commit\n";

        file_put_contents("{$folder}/update.sh", $update);

        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        $this->round();

        $seen = (string) file_get_contents("{$folder}/seen");
        $status = (string) file_get_contents("{$updates}/status");

        $this->assertStringContainsString('running=yes', $seen);
        $this->assertStringContainsString('step=build', $seen);
        $this->assertMatchesRegularExpression('/^target='.self::NEWEST.'$/m', $seen);
        $this->assertMatchesRegularExpression('/^started=\d+$/m', $seen);
        $this->assertStringContainsString('result=updated', $status);
        $this->assertMatchesRegularExpression('/^finished=\d+$/m', $status);
        $this->assertMatchesRegularExpression('/^updated=\d+$/m', $status);
        $this->assertStringNotContainsString('step=', $status);
        $this->assertStringContainsString('target='.self::NEWEST, $status);
    }

    public function test_a_failed_update_names_the_step_it_failed_in_after_its_lock_is_gone(): void
    {
        $folder = $this->installation();

        file_put_contents("{$folder}/storage/installation/reports/status", "result=updated\nfinished=100\n");

        $update = "cp storage/installation/reports/status seen\n"
            ."mkdir -p .update/lock\necho 'swap to ".self::NEWEST."' > .update/lock/phase\nsleep 2\n"
            ."rm -r .update/lock\nsleep 2\nexit 1\n";

        file_put_contents("{$folder}/update.sh", $update);
        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        $this->round();

        $status = (string) file_get_contents("{$folder}/storage/installation/reports/status");

        $this->assertStringContainsString('result=failed', $status);
        $this->assertStringContainsString('step=build', $status);
        $this->assertStringContainsString("updated=100\n", $status);
        $this->assertStringContainsString("updated=100\n", (string) file_get_contents("{$folder}/seen"));
    }

    public function test_an_update_clears_the_build_cache_only_when_the_setting_says_so(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/build-cache-cleared.json');

        $folder = $this->installation();

        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        file_put_contents("{$folder}/storage/installation/requests/build-cache", "keep\n");

        $this->round();

        $callsAfterKeep = $this->docker->calls();

        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        file_put_contents("{$folder}/storage/installation/requests/build-cache", "clear\n");

        $this->round();

        $this->assertNotContains('builder prune -af', $callsAfterKeep);
        $this->assertContains('builder prune -af', $this->docker->calls());
    }

    public function test_a_factory_reset_removes_the_services_with_their_data_and_starts_them_anew_on_an_empty_database(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/factory-reset.json');

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/reports";

        // An installed journal has the passwords of the viewer and of the guest program, which a reset keeps.
        File::put("{$folder}/storage/installation/artifact-viewer-password", 'a-password-of-the-viewer');
        File::put("{$folder}/storage/installation/guest-chat-password", 'a-password-of-the-guests');

        file_put_contents("{$folder}/storage/installation/requests/factory-reset", "yes\n");
        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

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
        $this->assertFileDoesNotExist("{$folder}/storage/installation/requests/factory-reset");
        $this->assertFileDoesNotExist("{$folder}/storage/installation/requests/request");
        $this->assertFileDoesNotExist("{$folder}/ran");
        $this->assertDirectoryDoesNotExist("{$folder}/.update/lock");
        $this->assertFileDoesNotExist("{$folder}/.update/work/dump");
    }

    public function test_a_factory_reset_waits_until_an_update_run_by_hand_is_done(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/factory-reset.json');

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/reports";

        $this->holdUpdateLock($folder);

        file_put_contents("{$folder}/storage/installation/requests/factory-reset", "yes\n");

        $this->round();

        $this->assertNotContains('compose down --volumes --remove-orphans', $this->docker->calls());
        $this->assertFileExists("{$folder}/.update/requests/factory-reset");

        new Filesystem()->deleteDirectory("{$folder}/.update/lock");

        $this->round();

        $this->assertContains('compose down --volumes --remove-orphans', $this->docker->calls());
        $this->assertFileDoesNotExist("{$folder}/storage/installation/requests/factory-reset");
    }

    public function test_an_uninstall_waits_until_an_update_run_by_hand_is_done(): void
    {
        $this->docker = self::dockerOfUninstall('uninstall-shared');

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/reports";

        $this->holdUpdateLock($folder);

        file_put_contents("{$folder}/storage/installation/requests/uninstall", "no\n");

        $this->round();

        $this->assertNotContains('compose down --volumes --remove-orphans --rmi local', $this->docker->calls());
        $this->assertFileExists("{$folder}/.update/requests/uninstall");

        new Filesystem()->deleteDirectory("{$folder}/.update/lock");

        $this->round();

        $this->assertContains('compose down --volumes --remove-orphans --rmi local', $this->docker->calls());
        $this->assertDirectoryDoesNotExist($folder);
    }

    #[TestWith(['uninstall.sh'], 'an uninstall')]
    #[TestWith(['factory-reset.sh'], 'a factory reset')]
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

        file_put_contents("{$folder}/storage/installation/requests/uninstall", "no\n");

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

        file_put_contents("{$folder}/storage/installation/requests/uninstall", "no\n");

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

        file_put_contents("{$folder}/storage/installation/requests/uninstall", "yes\n");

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
        $updates = "{$folder}/storage/installation/reports";

        $this->round();

        $this->assertSame("no\n", file_get_contents("{$updates}/docker-alone"));

        file_put_contents("{$folder}/storage/installation/requests/uninstall", "yes\n");

        $this->round();

        $this->assertDirectoryDoesNotExist($folder);
        $this->assertFileDoesNotExist($apt);
    }

    public function test_a_newer_commit_is_installed_by_itself_when_updating_automatically_is_on(): void
    {
        $folder = $this->installation();

        $this->knowNewest($folder);

        file_put_contents("{$folder}/storage/installation/requests/auto", "on\n");

        $this->round();

        $this->assertFileExists("{$folder}/ran");
        $this->assertSame(self::NEWEST, trim((string) file_get_contents("{$folder}/.installed-commit")));
    }

    public function test_updating_automatically_waits_an_hour_after_the_last_update(): void
    {
        $folder = $this->installation();

        $this->knowNewest($folder);

        file_put_contents("{$folder}/storage/installation/requests/auto", "on\n");
        file_put_contents("{$folder}/storage/installation/reports/status", 'finished='.(time() - 600)."\n");

        $this->round();

        $this->assertFileDoesNotExist("{$folder}/ran");
    }

    #[TestWith([self::LATER, 7200, false, true], 'another commit failed')]
    #[TestWith([self::NEWEST, 7200, true, true], 'an update is asked for')]
    #[TestWith([self::NEWEST, 7200, false, false], 'the newest commit failed hours ago')]
    #[TestWith([self::NEWEST, 90000, false, true], 'the newest commit failed a day ago')]
    public function test_updating_automatically_leaves_a_commit_that_failed_alone_for_a_day(
        string $target,
        int $secondsAgo,
        bool $isRequested,
        bool $isRun,
    ): void {
        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/reports";

        $this->knowNewest($folder);

        file_put_contents("{$folder}/storage/installation/requests/auto", "on\n");
        file_put_contents("{$updates}/status", "result=failed\ntarget={$target}\nfinished=".(time() - $secondsAgo)."\n");

        if ($isRequested) {
            file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");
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

        file_put_contents("{$folder}/.update/checked", (time() - 61)."\n");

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

        file_put_contents("{$folder}/.update/checked", "0\n");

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

        file_put_contents("{$folder}/.update/checked", "0\n");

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
        $haystack = (string) file_get_contents("{$folder}/storage/installation/reports/status");

        $this->assertStringContainsString(
            $needle,
            $haystack,
        );
    }

    public function test_a_round_reports_each_container_what_it_uses_the_end_of_its_log_and_every_other_journal(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/services-reported.json');

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/reports";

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

        $this->assertStringEqualsFile("{$folder}/storage/installation/reports/sign-ins", "tunler\t1\tada\ta.example\n");

        $this->round();

        $this->assertSame($before, $notices());
    }

    #[TestWith(['2147483648', true])]
    #[TestWith(['all of it', false], 'no number')]
    #[TestWith(['134217728', false], 'less than the agents use now')]
    public function test_a_round_gives_the_agents_docker_the_memory_the_journal_chose(string $bytes, bool $isGiven): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/agents-limited.json');

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/reports";

        file_put_contents("{$folder}/storage/installation/requests/agent-memory", $bytes.PHP_EOL);

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $given = array_filter(
            $this->docker->calls(),
            str_contains(?, "update --memory {$bytes} --memory-swap {$bytes}"),
        );

        $this->assertSame($isGiven, $given !== []);
    }

    public function test_a_link_in_the_place_of_a_request_is_never_followed(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/services-reported.json');

        $folder = $this->installation();
        $requests = "{$folder}/storage/installation/requests";
        $outside = "{$this->world()->home}/outside";

        $words = [
            'request' => 'yes',
            'factory-reset' => 'yes',
            'uninstall' => 'no',
            'auto' => 'on',
            'build-cache' => 'clear',
            'network-switch' => 'on',
            'machine-network' => 'network',
            'docker-memory' => '8192',
            'docker-memory-cancel' => 'yes',
            'docker-restart' => 'yes',
            'agent-memory' => '2147483648',
        ];

        mkdir($outside);

        foreach ($words as $name => $word) {
            file_put_contents("{$outside}/{$name}", "{$word}\n");

            symlink("{$outside}/{$name}", "{$requests}/{$name}");
        }

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$folder}/ran");
        $this->assertNotContains('compose down --volumes --remove-orphans', $this->docker->calls());

        foreach ($words as $name => $word) {
            $this->assertStringEqualsFile("{$outside}/{$name}", "{$word}\n");
            $this->assertFalse(is_link("{$requests}/{$name}"), $name);
            $this->assertFileDoesNotExist("{$folder}/.update/requests/{$name}");
        }
    }

    public function test_a_folder_by_the_name_of_a_request_goes(): void
    {
        $folder = $this->installation();
        $requests = "{$folder}/storage/installation/requests";

        mkdir("{$requests}/request/inside", 0777, true);

        $this->round();

        $this->assertDirectoryDoesNotExist("{$requests}/request");

        file_put_contents("{$requests}/request", "yes\n");

        $this->round();

        $this->assertFileExists("{$folder}/ran");
    }

    public function test_the_round_takes_nothing_away_outside_while_a_folder_of_requests_is_swapped(): void
    {
        $folder = $this->installation();
        $requests = "{$folder}/storage/installation/requests";
        $outside = "{$this->world()->home}/outside";

        mkdir($outside);
        mkdir("{$requests}/a");

        file_put_contents("{$outside}/kept", "kept\n");
        symlink("{$outside}/kept", "{$requests}/a/kept");
        file_put_contents("{$requests}/request", "yes\n");

        $this->world()->addExecutable('rm', <<<SH
            #!/bin/sh
            [ -L {$requests}/a ] || { /bin/rm -rf {$requests}/a; ln -s {$outside} {$requests}/a; }
            exec /bin/rm "\$@"

            SH);

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertStringEqualsFile("{$outside}/kept", "kept\n");
    }

    public function test_a_round_ends_when_a_request_becomes_a_pipe_while_it_is_read(): void
    {
        $folder = $this->installation();
        $request = "{$folder}/storage/installation/requests/request";

        file_put_contents($request, "yes\n");

        $this->world()->addExecutable('head', <<<SH
            #!/bin/sh
            [ -p {$request} ] || { rm -f {$request}; mkfifo {$request}; }
            exec /usr/bin/head "\$@"

            SH);

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileExists("{$folder}/ran");
    }

    public function test_a_round_ends_well_whatever_an_earlier_release_left_in_its_folder(): void
    {
        $folder = $this->installation();
        $earlier = "{$folder}/storage/installation/updates";

        mkdir("{$earlier}/status.new", 0777, true);

        file_put_contents("{$earlier}/logs", "a file\n");

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
    }

    public function test_a_reset_that_cannot_be_taken_never_runs_twice(): void
    {
        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Docker/factory-reset.json');

        $folder = $this->installation();
        $requests = "{$folder}/storage/installation/requests";

        file_put_contents("{$requests}/factory-reset", "yes\n");

        chmod($requests, 0500);

        try {
            $this->round();
            $this->round();
        } finally {
            chmod($requests, 0700);
        }

        $resets = array_keys($this->docker->calls(), 'compose down --volumes --remove-orphans', true);

        $this->assertLessThanOrEqual(1, count($resets));
    }

    #[TestWith(['two words', false], 'two words')]
    #[TestWith(['ghp_made-up.key_1', true], 'one word of a key')]
    #[TestWith(["x\"\nurl = \"https://example.org/text\"", false], 'several lines')]
    public function test_only_one_word_of_a_key_is_taken_from_the_journal(string $answer, bool $isTaken): void
    {
        $start = "{$this->world()->home}/key.sh";
        $given = "{$this->world()->home}/answer";
        $library = dirname(__DIR__, 2).'/scripts/lib/github-key.sh';

        file_put_contents($given, "{$answer}\n");
        file_put_contents($start, '. '.dirname($library)."/cluster-journal.sh\nrun_in_app() { cat {$given}; }\n. {$library}\nread_github_key\n");

        $run = $this->world()->run($start);

        $this->assertSame($isTaken, $run->exitCode === 0);
        $this->assertSame($isTaken ? "{$answer}\n" : '', $run->output);
    }

    public function test_a_round_and_an_update_end_with_an_app_that_never_answers(): void
    {
        $folder = $this->installation();

        $this->world()->addExecutable('docker', "#!/bin/sh\ncase \"\$*\" in 'compose exec -T app '*) exec sleep 100 ;; esac\nexit 1\n");

        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        $start = "{$this->world()->home}/limited.sh";

        file_put_contents($start, "exec sh {$folder}/scripts/updater.sh\n");

        $run = $this->world()->run($start, [
            'UPDATER_ROUND' => 'once',
            'JOURNAL_APP_ANSWER_SECONDS' => '0.1',
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileExists("{$folder}/ran");
    }

    public function test_a_waiting_request_is_reported_until_the_updater_is_done_with_it(): void
    {
        $folder = $this->installation();
        $reports = "{$folder}/storage/installation/reports";

        file_put_contents("{$folder}/update.sh", "cat {$reports}/taken-request > seen 2> /dev/null || :\n");

        $this->holdUpdateLock($folder);

        file_put_contents("{$folder}/storage/installation/requests/uninstall", "no\n");

        $this->round();

        $this->assertMatchesRegularExpression('/^no \d+$/', trim((string) file_get_contents("{$reports}/taken-uninstall")));
    }

    #[TestWith(['sh', ''], 'the shell of the machine')]
    #[TestWith(['bash', '--posix'], 'the shell a Mac has')]
    public function test_a_command_in_what_the_journal_writes_never_runs(string $shell, string $option): void
    {
        $look = "{$this->world()->home}/look.sh";

        file_put_contents($look, "command -v {$shell}\n");

        if ($this->world()->run($look)->exitCode !== 0) {
            $this->markTestSkipped("This machine has no {$shell}.");
        }

        $folder = $this->installation();
        $updates = "{$folder}/storage/installation/reports";
        $made = "{$this->world()->home}/x";
        $start = "{$this->world()->home}/round.sh";

        file_put_contents($start, "exec {$shell} {$option} {$folder}/scripts/updater.sh\n");

        foreach (["\$(touch {$made})", "a[\$(touch {$made})]", "HOME[\$(touch {$made})]"] as $text) {
            $names = [
                'request',
                'factory-reset',
                'uninstall',
                'auto',
                'build-cache',
                'network-switch',
                'agent-memory',
                'docker-restart',
            ];

            foreach ([...$names, 'machine-network', 'docker-memory', 'docker-memory-cancel'] as $name) {
                file_put_contents("{$folder}/storage/installation/requests/{$name}", "{$text}\n");
            }

            file_put_contents("{$updates}/checked", "{$text}\n");
            file_put_contents("{$updates}/docker-low-rounds", "{$text}\n");
            file_put_contents("{$updates}/status", "result=failed\ntarget=".self::NEWEST."\nfinished={$text}\n");
            file_put_contents("{$folder}/.update/checked", "{$text}\n");

            $run = $this->world()->run($start, ['UPDATER_ROUND' => 'once']);

            $this->assertSame(0, $run->exitCode, $run->errorOutput);
            $this->assertFileDoesNotExist($made);
            $this->assertFileDoesNotExist("{$folder}/ran");
        }
    }

    #[TestWith([''], 'an empty file')]
    #[TestWith(["yes\nyes\n"], 'two lines')]
    #[TestWith(["yes please\n"], 'another word')]
    #[TestWith(["yes\n\n"], 'an empty second line')]
    public function test_a_request_of_another_form_is_refused(string $text): void
    {
        $folder = $this->installation();

        file_put_contents("{$folder}/storage/installation/requests/request", $text);

        $this->round();

        $this->assertFileDoesNotExist("{$folder}/ran");
    }

    #[TestWith([100, true], '100 characters')]
    #[TestWith([101, false], '101 characters')]
    public function test_a_request_is_read_up_to_100_characters(int $length, bool $isRead): void
    {
        $start = "{$this->world()->home}/read.sh";
        $request = "{$this->world()->home}/number";
        $library = dirname(__DIR__, 2).'/scripts/lib/update-requests.sh';

        file_put_contents($request, str_repeat('1', $length)."\n");
        file_put_contents($start, ". {$library}\nread_request {$request} number\n");

        $this->assertSame($isRead, $this->world()->run($start)->exitCode === 0);
    }

    public function test_the_switches_of_an_earlier_release_are_read_once_no_update_can_go_back(): void
    {
        $folder = $this->installation();
        $earlier = "{$folder}/storage/installation/updates";

        mkdir($earlier);

        $this->knowNewest($folder);

        $this->holdUpdateLock($folder);

        file_put_contents("{$earlier}/auto", "on\n");

        $this->round();

        $this->assertFileDoesNotExist("{$folder}/.update/requests/auto");
        $this->assertFileDoesNotExist("{$folder}/ran");

        new Filesystem()->deleteDirectory("{$folder}/.update/lock");

        $this->round();

        $this->assertStringEqualsFile("{$folder}/.update/requests/auto", "on\n");
        $this->assertStringEqualsFile("{$earlier}/auto", "on\n");
        $this->assertFileExists("{$folder}/ran");

        file_put_contents("{$earlier}/auto", "off\n");

        unlink("{$folder}/.update/requests/auto");

        $this->round();

        $this->assertFileDoesNotExist("{$folder}/.update/requests/auto");
    }

    public function test_an_installation_of_an_earlier_release_keeps_its_switches_and_nothing_it_asked(): void
    {
        $this->docker = RecordedDocker::missing();

        $this->docker->addExecutable('docker', <<<'SH'
            #!/bin/sh
            [ "$*" != "compose --profile machine-connect port machine-connect 54719" ] || { echo 192.168.10.2:54721; exit 0; }
            exit 1

            SH);

        $folder = $this->installation();
        $earlier = "{$folder}/storage/installation/updates";

        $files = [
            'auto' => "off\n",
            'build-cache' => "clear\n",
            'hot-reload' => "off\n",
            'machine-network' => "network\n",
            'agent-memory' => "2147483648\n",
            'network/switch' => "off\n",
            'request' => "yes\n",
            'factory-reset' => "yes\n",
            'status' => "result=failed\n",
        ];

        mkdir("{$earlier}/network", 0777, true);

        foreach ($files as $name => $text) {
            file_put_contents("{$earlier}/{$name}", $text);
        }

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$folder}/ran");
        $this->assertStringEqualsFile("{$folder}/.update/requests/build-cache", "clear\n");
        $this->assertStringEqualsFile("{$folder}/.update/requests/machine-network", "network\n");
        $this->assertStringEqualsFile("{$folder}/.update/requests/agent-memory", "2147483648\n");
        $this->assertStringEqualsFile("{$folder}/.update/requests/network-switch", "off\n");
        $this->assertStringEqualsFile("{$folder}/storage/installation/reports/network/switch", "off\n");
        $this->assertStringEqualsFile("{$folder}/storage/installation/reports/machine-network-port", "54721\n");

        foreach ($files as $name => $text) {
            $this->assertStringEqualsFile("{$earlier}/{$name}", $text);
        }
    }

    public function test_a_switch_the_journal_gave_since_is_kept_over_the_earlier_one(): void
    {
        $folder = $this->installation();
        $earlier = "{$folder}/storage/installation/updates";

        mkdir($earlier);

        file_put_contents("{$earlier}/build-cache", "clear\n");
        file_put_contents("{$folder}/storage/installation/requests/build-cache", "keep\n");

        $this->round();

        $this->assertStringEqualsFile("{$folder}/.update/requests/build-cache", "keep\n");
    }

    public function test_a_round_without_docker_keeps_no_report(): void
    {
        $folder = $this->installation();

        $this->round();

        $this->assertFileDoesNotExist("{$folder}/storage/installation/reports/reported");
    }

    /**
     * @param  'request'|'extension-request'  $request
     */
    #[TestWith(['request', [
        'cat' => 12,
        'date' => 8,
        'docker' => 4,
        'head' => 4,
        'mkfifo' => 4,
        'mktemp' => 4,
        'mv' => 8,
        'rm' => 4,
        'sed' => 22,
        'sleep' => 60,
        'tail' => 6,
        'wc' => 10,
    ]], 'an update')]
    #[TestWith(['extension-request', [
        'cat' => 12,
        'date' => 6,
        'mv' => 6,
        'sed' => 18,
        'sleep' => 60,
        'tail' => 6,
        'wc' => 6,
    ]], 'a change of an extension')]
    public function test_an_unchanged_minute_starts_no_more_programs_than_this(string $request, array $most): void
    {
        $folder = $this->installation();
        $line = $request === 'request' ? 'yes' : 'install '.str_repeat('a', 26).' '.str_repeat('b', 26);

        $this->world()->addExecutable('docker', "#!/bin/sh\nexit 0\n");
        $this->waitForTheMinute($folder);
        $this->world()->countPrograms("cp \"\$HOME/journal/storage/installation/reports/status\" \"\$HOME/seen\"\n"
            ."echo done > \"\$HOME/release\"\n");

        file_put_contents("{$folder}/storage/installation/requests/{$request}", "{$line}\n");

        $run = $this->round();

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $counts = $this->world()->programsOfTheMinute();

        foreach ($counts as $program => $count) {
            $this->assertLessThanOrEqual($most[$program] ?? 0, $count, "{$program}: ".json_encode($counts));
        }

        preg_match('/^beat=(\d+)$/m', (string) file_get_contents("{$this->world()->home}/seen"), $beat);
        preg_match('/^started=(\d+)$/m', (string) file_get_contents("{$this->world()->home}/seen"), $started);

        // The journal takes an updater for stopped after thirty seconds without a heartbeat.
        $this->assertGreaterThan((int) $started[1] + 40, (int) $beat[1]);
    }

    public function test_a_stop_asked_while_a_change_runs_reaches_it(): void
    {
        $folder = $this->installation();

        file_put_contents("{$folder}/update.sh", "sleep 1\necho ".str_repeat('b', 26)." > storage/installation/requests/extension-stop\n"
            ."for look in \$(seq 100); do [ ! -f .update/requests/extension-stop ] || { echo seen > ran; exit; }; sleep 0.1; done\n");
        file_put_contents(
            "{$folder}/storage/installation/requests/extension-request",
            'install '.str_repeat('a', 26).' '.str_repeat('b', 26)."\n",
        );

        $this->round();

        $this->assertFileExists("{$folder}/ran");
    }

    public function test_a_line_written_while_an_update_runs_is_told_before_it_ends(): void
    {
        $folder = $this->installation();
        $call = 'compose exec -T app php artisan journal:update-log-reported 1';

        $this->world()->addExecutable('docker', "#!/bin/sh\necho \"\$*\" >> \"\$HOME/told\"\n");

        file_put_contents("{$folder}/update.sh", "sleep 2\necho halfway\n"
            ."for look in \$(seq 200); do ! grep -qx '{$call}' \"\$HOME/told\" || { echo seen > ran; exit; }; sleep 0.1; done\n");
        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        $this->round();

        $this->assertFileExists("{$folder}/ran");
    }

    public function test_an_update_that_is_killed_is_seen_and_ends_as_failed_with_its_last_line(): void
    {
        $folder = $this->installation();

        file_put_contents("{$folder}/update.sh", "sleep 1\necho last words\nkill -9 \$\$\n");
        file_put_contents("{$folder}/storage/installation/requests/request", "yes\n");

        $this->round();

        $this->assertStringContainsString('result=failed', $this->statusOf($folder));
        $this->assertStringContainsString("last words\n", (string) file_get_contents("{$folder}/storage/installation/reports/last.log"));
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
     * Runs one round of the updater of the installation, with the settings given.
     *
     * @param  array<string, string>  $environment
     */
    private function round(array $environment = []): ShellRun
    {
        $docker = $this->world();

        return $docker->run("{$docker->home}/journal/scripts/updater.sh", ['UPDATER_ROUND' => 'once', ...$environment]);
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
        mkdir("{$folder}/storage/installation/requests", 0777, true);
        mkdir("{$folder}/storage/installation/reports");
        mkdir("{$folder}/.update");

        copy(dirname(__DIR__, 2).'/scripts/updater.sh', "{$folder}/scripts/updater.sh");
        copy(dirname(__DIR__, 2).'/scripts/factory-reset.sh', "{$folder}/scripts/factory-reset.sh");

        copy(dirname(__DIR__, 2).'/scripts/uninstall.sh', "{$folder}/scripts/uninstall.sh");

        new Filesystem()->copyDirectory(dirname(__DIR__, 2).'/scripts/lib', "{$folder}/scripts/lib");

        new Filesystem()->copyDirectory(dirname(__DIR__, 2).'/installer/lib', "{$folder}/installer/lib");

        new Filesystem()->copyDirectory(dirname(__DIR__, 2).'/resources/terminal', "{$folder}/resources/terminal");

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
        return (string) file_get_contents("{$folder}/storage/installation/reports/status");
    }

    /**
     * The updater looked for a newer commit a moment ago and found one.
     */
    private function knowNewest(string $folder): void
    {
        file_put_contents("{$folder}/.update/newest", self::NEWEST."\n");
        file_put_contents("{$folder}/.update/checked", time()."\n");
    }

    /**
     * An update.sh that starts its build and then waits until the test lets it end.
     */
    private function waitForTheMinute(string $folder): void
    {
        posix_mkfifo("{$this->world()->home}/release", 0600);

        file_put_contents("{$folder}/update.sh", "mkdir -p .update/lock .update/extension\necho 'build ' > .update/lock/phase\n"
            ."echo build > .update/extension/step\necho box > .update/extension/subject\necho building\n"
            ."read -r done < \"\$HOME/release\"\n");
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
