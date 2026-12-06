<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockInstallation;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * The update script an installation runs on every push, run for real against a mock Docker: what it
 * builds, migrates and records for a push, and what it leaves alone when a step fails.
 */
#[TimeLimit(seconds: 30, reason: 'Each test runs the real update script, which starts a few hundred small programs.')]
#[OverTheWire]
final class UpdateTest extends TestCase
{
    private const string MIGRATE = 'migrate';

    private const string STRAY_CLASS = 'app/Models/ProgramConversation.php';

    private const string GENERATED_FILE = 'resources/js/generated/routes.ts';

    private const string SAVE_CALL = 'save -o';

    private const string UPDATER_PROFILE = '--profile updater';

    private const string BUILD = 'build updater';

    private const string REBUILD = 'migrate:fresh';

    private const string RESTART = ' restart ';

    private const string MOUNTING_SERVICE = 'web';

    private const string ROLL = '--scale app=2';

    private const string PRUNE_BUILD_CACHE = 'builder prune';

    private const string DATABASE_VOLUME = 'journal-test_postgres-data';

    private const string REQUESTED_EXPORTS = 'project-exports/asked.list';

    private const string BOUND_EXPORTS = 'project-exports/bound.list';

    private const string EXPORT_REFUSAL = 'project-exports/refusal.txt';

    private const string DAEMON_START = 'up -d --wait agent-docker';

    private const string ACTIVATE_PROFILES = 'profile:activate';

    private MockInstallation $installation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installation = MockInstallation::contained();
    }

    protected function tearDown(): void
    {
        $this->installation->remove();

        parent::tearDown();
    }

    public function test_a_first_install_records_the_commit_provisions_the_projects_and_builds_the_agent_images(): void
    {
        $pushed = $this->installation->push(['README.md' => 'first']);

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getOutput().$update->getErrorOutput());
        $this->assertSame($pushed, $this->installation->installedCommit());
        $this->assertTrue($this->installation->docker->wasRequested('artisan', 'projects:local-provision'));
        $this->assertTrue($this->installation->docker->wasRequested('artisan', 'agents:build-images'));
        $this->assertTrue($this->installation->docker->wasRequested('DOCKER_HOST=unix:///run/agent-docker/docker.sock agent-docker sh -s'));
        $this->assertTrue($this->installation->holdsFile('storage/installation/machine-id'));
        $this->assertTrue($this->installation->holdsFile('storage/installation/root.txt'));
        $this->assertSame([$pushed, 'done'], [$this->installation->updateState()['commit'], $this->installation->updateState()['step']]);
    }

    public function test_an_install_without_a_credentials_key_gets_one_in_the_credentials_settings_file_and_keeps_it_after(): void
    {
        $this->installation->push(['README.md' => 'first']);

        $this->installation->update();
        $key = $this->installation->credentialsSetting('INTEGRATION_CREDENTIALS_KEY');
        $this->installation->push(['README.md' => 'second']);
        $this->installation->update();

        $this->assertSame(32, strlen((string) base64_decode($key, true)));
        $this->assertSame($key, $this->installation->credentialsSetting('INTEGRATION_CREDENTIALS_KEY'));
        $this->assertSame('', $this->installation->setting('INTEGRATION_CREDENTIALS_KEY'));
        $this->assertSame(0600, $this->installation->modeOf('.credentials.env'));
    }

    public function test_a_credentials_key_an_older_install_kept_in_its_settings_moves_to_the_credentials_settings_file(): void
    {
        $key = base64_encode(str_repeat('k', 32));
        $this->installation->useSetting('INTEGRATION_CREDENTIALS_KEY', $key);
        $this->installation->push(['README.md' => 'first']);

        $this->installation->update();

        $this->assertSame($key, $this->installation->credentialsSetting('INTEGRATION_CREDENTIALS_KEY'));
        $this->assertSame('', $this->installation->setting('INTEGRATION_CREDENTIALS_KEY'));
    }

    public function test_sealed_credentials_on_the_accounts_volume_move_once_into_the_credential_services_volume(): void
    {
        $this->installation->push(['README.md' => 'first']);

        $this->installation->update();
        $this->installation->push(['README.md' => 'second']);
        $this->installation->update();

        $this->assertCount(1, $this->installation->docker->callsHolding('take-sealed-credentials.sh'));
        $this->assertTrue($this->installation->docker->wasRequested('_accounts-data:/srv/journal/accounts', ' credentials '));
        $this->assertTrue($this->installation->holdsFile('storage/installation/credentials-moved'));
        $this->assertTrue($this->installation->docker->wasRequested('build app share credentials web'));
    }

    public function test_an_install_forgets_an_owner_password_an_older_installer_kept_and_never_sets_one(): void
    {
        $this->installation->useSetting('JOURNAL_OWNER_PASSWORD', 'older-dummy-secret');
        $this->installation->push(['README.md' => 'first']);

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getOutput().$update->getErrorOutput());
        $this->assertSame('', $this->installation->setting('JOURNAL_OWNER_PASSWORD'));
        $this->assertFalse($this->installation->docker->wasRequested('access:owner'));
        $this->assertFalse($this->installation->holdsFile('.env.previous'));
    }

    public function test_every_install_activates_the_profiles_so_a_changed_built_in_comes_with_it(): void
    {
        $this->installation->push(['README.md' => 'first']);
        $this->installation->update();
        $this->installation->docker->forgetCalls();
        $this->installation->push(['docs/notes.md' => '# Notes']);

        $update = $this->installation->update();

        $this->assertTrue($update->isSuccessful(), $update->getErrorOutput());
        $this->assertTrue($this->installation->docker->wasRequested('artisan', self::ACTIVATE_PROFILES));
    }

    public function test_a_round_writes_each_service_s_last_log_lines_the_dispatcher_s_included(): void
    {
        $this->installation->push(['README.md' => 'first']);
        $this->installation->update();

        $this->installation->update();

        $this->assertTrue($this->installation->holdsFile('storage/installation/service-logs/app.log'));
        $this->assertTrue($this->installation->holdsFile('storage/installation/service-logs/dispatcher.log'));
        $this->assertTrue($this->installation->docker->wasRequested('logs --no-color --tail 1000'));
    }

    public function test_fresh_service_logs_are_reused_until_the_snapshot_expires(): void
    {
        $this->installation->push(['README.md' => 'first']);
        $this->installation->update();
        $this->installation->update();
        $this->installation->docker->forgetCalls();

        $this->installation->update();

        $this->assertFalse($this->installation->docker->wasRequested('logs --no-color --tail 1000'));

        $this->installation->writeFile('storage/installation/service-logs/.refreshed', "0\napp\n");
        $this->installation->update();

        $this->assertTrue($this->installation->docker->wasRequested('logs --no-color --tail 1000'));
    }

    public function test_an_install_whose_front_door_port_another_program_holds_moves_to_the_next_free_one(): void
    {
        $this->installation->useSetting('APP_URL', 'http://localhost:54700');
        $this->installation->docker->holdPorts(54700, 54701);
        $this->installation->push(['README.md' => 'first']);

        $update = $this->installation->update();

        $this->assertTrue($update->isSuccessful(), $update->getErrorOutput());
        $this->assertSame(
            ['54702', 'http://localhost:54702'],
            [$this->installation->setting('APP_PORT'), $this->installation->setting('APP_URL')],
        );
    }

    public function test_a_server_keeps_its_front_door_port_when_another_program_holds_it(): void
    {
        $this->installation->useSetting('APP_URL', 'https://journal.example.test');
        $this->installation->docker->holdPorts(54700);
        $this->installation->push(['README.md' => 'first']);

        $update = $this->installation->update();

        $this->assertFalse($update->isSuccessful());
        $this->assertSame('', $this->installation->setting('APP_PORT'));
    }

    public function test_a_push_whose_images_come_out_the_same_leaves_the_running_app_and_saves_no_image(): void
    {
        $this->installation->update();
        $this->installation->docker->buildFromCache();
        $this->installation->docker->forgetCalls();
        $pushed = $this->installation->push(['docs/notes.md' => '# Notes']);

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getOutput().$update->getErrorOutput());
        $this->assertSame($pushed, $this->installation->installedCommit());
        $this->assertStringStartsWith($pushed, $this->installation->installedVersion());
        $this->assertFalse($this->installation->docker->wasRequested(self::ROLL));
        $this->assertFalse($this->installation->docker->wasRequested(self::SAVE_CALL));
    }

    public function test_a_push_that_changes_the_app_image_rolls_the_app_onto_it(): void
    {
        $this->installation->update();
        $this->installation->docker->forgetCalls();
        $this->installation->push(['resources/js/pages/Home.vue' => '<template />']);

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getOutput().$update->getErrorOutput());
        $this->assertTrue($this->installation->docker->wasRequested(self::ROLL));
        $this->assertTrue($this->installation->docker->wasRequested('stop app-1'));
    }

    public function test_a_php_change_rolls_app_while_the_web_image_stays_cached(): void
    {
        $this->installation->update();
        $docker = $this->installation->docker;
        $firstApp = $docker->buildsOf('journal-app');
        $firstWeb = $docker->buildsOf('journal-web');
        $docker->cacheImages('journal-web');
        $docker->forgetCalls();
        $this->installation->push(['app/PhpChange.php' => '<?php']);

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getOutput().$update->getErrorOutput());
        $this->assertSame($firstApp + 1, $docker->buildsOf('journal-app'));
        $this->assertSame($firstWeb, $docker->buildsOf('journal-web'));
        $this->assertTrue($docker->wasRequested(self::ROLL));
    }

    /**
     * A change to the agent's sources that leaves its image the same, such as a test file, costs a cached
     * build and nothing more: no check runs in the image and no archive is written.
     */
    public function test_a_failed_install_prunes_what_its_build_left_behind(): void
    {
        $this->installation->update();
        $this->installation->push(['database/migrations/2026_01_01_000000_create_notes_table.php' => '<?php']);
        $this->installation->docker->failCallsHolding(self::MIGRATE);
        $this->installation->docker->forgetCalls();

        $update = $this->installation->update();

        $this->assertNotSame(0, $update->getExitCode());
        $this->assertGreaterThan(
            $this->lastCallHolding(self::MIGRATE),
            $this->lastCallHolding(self::PRUNE_BUILD_CACHE),
        );
    }

    private function lastCallHolding(string $piece): int
    {
        $calls = $this->installation->docker->calls();

        return array_key_last(array_filter($calls, fn (string $call): bool => str_contains($call, $piece)));
    }

    public function test_an_install_prunes_unused_volumes_and_keeps_the_database(): void
    {
        $this->installation->docker->holdVolumes(self::DATABASE_VOLUME);

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getOutput().$update->getErrorOutput());
        $this->assertSame([self::DATABASE_VOLUME], $this->installation->docker->volumes());
        $this->assertTrue($this->installation->docker->wasRequested('volume prune --force'));
    }

    public function test_a_migration_that_fails_keeps_the_installed_commit_and_records_the_failed_one(): void
    {
        $this->installation->update();
        $installed = $this->installation->installedCommit();
        $pushed = $this->installation->push(['database/migrations/2026_01_01_000000_create_notes_table.php' => '<?php']);
        $this->installation->docker->failCallsHolding(self::MIGRATE);

        $update = $this->installation->update();

        $this->assertNotSame(0, $update->getExitCode());
        $this->assertSame($pushed, $this->installation->failedCommit());
        $this->assertSame($installed, $this->installation->installedCommit());
        $this->assertSame(
            ['commit' => $pushed, 'step' => 'failed-installing', 'installedCommit' => $installed],
            array_intersect_key($this->installation->updateState(), array_flip(['commit', 'step', 'installedCommit'])),
        );
    }

    public function test_an_unreadable_migration_diff_fails_the_installation(): void
    {
        $this->installation->update();
        $installed = $this->installation->installedCommit();
        $pushed = $this->installation->push(['README.md' => 'changed']);
        $this->installation->docker->forgetCalls();
        $this->installation->failMigrationDiff();

        $update = $this->installation->update();

        $this->assertNotSame(0, $update->getExitCode());
        $this->assertSame($installed, $this->installation->installedCommit());
        $this->assertSame($pushed, $this->installation->failedCommit());
        $this->assertSame('failed-installing', $this->installation->updateState()['step']);
        $this->assertFalse($this->installation->docker->wasRequested(self::MIGRATE));
    }

    public function test_status_preserves_a_commit_subject_with_controls_and_template_syntax(): void
    {
        $subject = "Keep \"quotes\", backslash \\, \t and {{step}}";
        $this->installation->push(['README.md' => 'changed'], $subject);

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode());
        $this->assertSame($subject, $this->installation->updateState()['subject']);
    }

    public function test_a_file_a_failed_install_left_goes_once_a_later_commit_no_longer_holds_it(): void
    {
        $this->installation->push(['.gitignore' => "/resources/js/generated/\n"]);
        $this->installation->update();
        $this->installation->writeFile(self::GENERATED_FILE, 'export {};');
        $this->installation->push([
            self::STRAY_CLASS => '<?php',
            'database/migrations/2026_01_01_000000_create_notes_table.php' => '<?php',
        ]);
        $this->installation->docker->failCallsHolding(self::MIGRATE);
        $this->installation->update();
        $this->installation->docker->stopFailingCalls();
        $this->installation->pushRemoval([self::STRAY_CLASS]);

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getErrorOutput());
        $this->assertFalse($this->installation->holdsFile(self::STRAY_CLASS));
        $this->assertTrue($this->installation->holdsFile(self::GENERATED_FILE));
        $this->assertTrue($this->installation->holdsFile('database/migrations/2026_01_01_000000_create_notes_table.php'));
    }

    public function test_a_push_without_a_migration_runs_none(): void
    {
        $this->installation->update();
        $this->installation->docker->forgetCalls();
        $this->installation->push(['app/Models/Task.php' => '<?php']);

        $this->installation->update();

        $this->assertFalse($this->installation->docker->wasRequested(self::MIGRATE));
    }

    public function test_the_updater_replaces_itself_only_when_its_loop_changed(): void
    {
        $this->installation->update();
        $replacedBefore = $this->installation->docker->wasRequested(self::UPDATER_PROFILE, self::BUILD);
        $this->installation->push(['.docker/updater/loop.sh' => '#!/bin/sh']);

        $this->installation->update();

        $this->assertFalse($replacedBefore);
        $this->assertTrue($this->installation->docker->wasRequested(self::UPDATER_PROFILE, self::BUILD));
    }

    public function test_a_changed_migration_rebuilds_the_database(): void
    {
        $migration = 'database/migrations/2026_01_01_000000_create_notes_table.php';
        $this->installation->push([$migration => '<?php']);
        $this->installation->update();
        $this->installation->docker->forgetCalls();
        $pushed = $this->installation->push([$migration => '<?php // changed']);

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getOutput().$update->getErrorOutput());
        $this->assertSame($pushed, $this->installation->installedCommit());
        $this->assertTrue($this->installation->docker->wasRequested(self::REBUILD));
    }

    public function test_a_folder_the_owner_requested_for_is_bound_between_commits(): void
    {
        $this->installation->update();
        $this->installation->docker->forgetCalls();
        $this->installation->writeFile(self::REQUESTED_EXPORTS, "books /srv/journal-test/books\n");

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getOutput().$update->getErrorOutput());
        $this->assertTrue($this->installation->docker->wasRequested('source=/srv/journal-test/books'));
        $this->assertTrue($this->installation->docker->wasRequested(self::DAEMON_START));
        $this->assertTrue($this->installation->holdsFile(self::BOUND_EXPORTS));
        $this->assertFalse($this->installation->holdsFile(self::EXPORT_REFUSAL));
    }

    public function test_an_export_waits_until_the_container_start_releases_its_share_of_the_export_lock(): void
    {
        $this->installation->update();
        $this->installation->docker->forgetCalls();
        $this->installation->writeFile(self::REQUESTED_EXPORTS, "books /srv/journal-test/books\n");

        $deferred = $this->installation->updateDuringContainerStart();

        $this->assertTrue($deferred->isSuccessful(), $deferred->getErrorOutput());
        $this->assertFalse($this->installation->docker->wasRequested(self::DAEMON_START));
        $this->assertFalse($this->installation->holdsFile(self::BOUND_EXPORTS));

        $applied = $this->installation->update();

        $this->assertTrue($applied->isSuccessful(), $applied->getErrorOutput());
        $this->assertTrue($this->installation->docker->wasRequested(self::DAEMON_START));
        $this->assertTrue($this->installation->holdsFile(self::BOUND_EXPORTS));
    }

    public function test_a_folder_the_journal_keeps_is_made_and_bound_between_commits(): void
    {
        $this->installation->update();
        $this->installation->docker->forgetCalls();
        $this->installation->writeFile('project-exports/managed.list', "clone-1\n");

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getOutput().$update->getErrorOutput());
        $this->assertFalse($this->installation->holdsFile(self::EXPORT_REFUSAL));
        $this->assertTrue($this->installation->holdsFile('project-checkouts/clone-1'));
        $this->assertTrue($this->installation->docker->wasRequested(self::DAEMON_START));
        $this->assertTrue($this->installation->holdsFile(self::BOUND_EXPORTS));
    }

    public function test_a_working_copy_binds_its_requested_folders_and_never_installs_a_commit(): void
    {
        $this->installation->update();
        $checkedOut = $this->installation->installedCommit();
        $this->installation->deleteFile('.installed-commit');
        $this->installation->deleteFile('storage/installation/service-logs/app.log');
        $this->installation->writeFile('.git/HEAD', "ref: refs/heads/version-6\n");
        $this->installation->writeFile(self::REQUESTED_EXPORTS, "books /srv/journal-test/books\n");
        $this->installation->push(['app/Models/Task.php' => '<?php']);

        $update = $this->installation->update();

        $this->assertSame(0, $update->getExitCode(), $update->getOutput().$update->getErrorOutput());
        $this->assertTrue($this->installation->docker->wasRequested('source=/srv/journal-test/books'));
        $this->assertTrue($this->installation->holdsFile(self::BOUND_EXPORTS));
        $this->assertTrue($this->installation->holdsFile('storage/installation/service-logs/app.log'));
        $this->assertFalse($this->installation->holdsFile('app/Models/Task.php'));
        $this->assertSame('', $this->installation->installedCommit());
    }

    public function test_a_refused_folder_keeps_the_binds_and_says_why(): void
    {
        $this->installation->update();
        $this->installation->docker->failCallsHolding('source=/srv/journal-test/missing');
        $this->installation->docker->forgetCalls();
        $this->installation->writeFile(self::REQUESTED_EXPORTS, "lost /srv/journal-test/missing\n");

        $this->installation->update();

        $this->assertTrue($this->installation->holdsFile(self::EXPORT_REFUSAL));
        $this->assertFalse($this->installation->holdsFile(self::BOUND_EXPORTS));
        $this->assertFalse($this->installation->docker->wasRequested(self::DAEMON_START));
    }

    public function test_a_service_is_restarted_when_a_file_mounted_into_it_changed(): void
    {
        $this->installation->update();
        $this->installation->docker->forgetCalls();
        $this->installation->push(['.docker/web/Caddyfile' => 'changed']);

        $this->installation->update();
        $restartedForItsFile = $this->installation->docker->wasRequested(self::RESTART, self::MOUNTING_SERVICE);
        $this->installation->docker->forgetCalls();
        $this->installation->push(['app/Models/Task.php' => '<?php']);
        $this->installation->update();

        $this->assertTrue($restartedForItsFile);
        $this->assertFalse($this->installation->docker->wasRequested(self::RESTART));
    }

    public function test_a_round_of_the_loop_fetches_the_update_script_of_the_newest_commit_and_runs_it(): void
    {
        $pushed = $this->installation->push(['README.md' => 'first']);

        $this->installation->runLoopOnce();

        $this->assertTrue($this->installation->wasFetched($pushed));
        $this->assertSame($pushed, $this->installation->installedCommit());
    }

    public function test_a_round_of_the_loop_in_a_working_copy_runs_its_script_and_fetches_none(): void
    {
        $this->installation->update();
        $checkedOut = $this->installation->installedCommit();
        $this->installation->writeFile('.git/HEAD', "ref: refs/heads/version-6\n");
        $pushed = $this->installation->push(['README.md' => 'second']);

        $this->installation->runLoopOnce();

        $this->assertFalse($this->installation->wasFetched($pushed));
        $this->assertSame($checkedOut, $this->installation->installedCommit());
    }
}
