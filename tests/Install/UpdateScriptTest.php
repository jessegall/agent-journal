<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsRunningWorkers;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * update.sh, run for real as a shell script in an installation that install.sh made, against a docker that answers
 * from recordings, with the branch's tarball served from a local repository folder.
 */
#[TestSubject('update.sh')]
final class UpdateScriptTest extends EngineTestCase
{
    use CountsRunningWorkers;
    use NamesReleaseImages;
    use PublishesPrograms;

    /**
     * The bit of a file's mode that lets every user read it.
     */
    private const int READABLE_BY_OTHERS = 0004;

    private const string DUMP = 'compose exec -T postgres pg_dump -U journal -d journal'
        .' --exclude-table-data=public.artifact_links --exclude-table-data=public.artifact_link_lease'
        .' --exclude-table-data=public.artifact_releases --exclude-table-data=public.artifact_release_screens'
        .' --exclude-table-data=public.shared_links --exclude-table-data=public.shared_copies'
        .' --exclude-table-data=public.journal_guest_links --exclude-table-data=public.journal_guest_requests'
        .' --exclude-table-data=public.journal_guest_lines --exclude-table-data=public.journal_guest_lease';

    private const string DOCKER_VERSION_LOOK = 'info --format {{.ServerVersion}}';

    /**
     * The call that removes every image of the installation no name points at.
     */
    private const string IMAGE_PRUNE = 'image prune -f --filter label=com.docker.compose.project=journal-fake';

    private const string COMPOSE_BUILD = 'compose build';

    /**
     * The log of a new app that failed.
     */
    private const string APP_LOGS = 'compose logs --no-color --tail 100 app';

    private const string RUNNING_WORK = 'Storage work (backup) in project 5';

    private const string RUNNING_WORK_LOOK = 'compose exec -T app php artisan journal:running-work';

    private const string DATABASE_DUMP = 'PostgreSQL database dump';

    private const string AGENT_IMAGE_BUILD = 'compose exec -T app php artisan agent-images:build';

    private const string COMPOSE_UP = 'compose up -d --remove-orphans';

    private const string DEMO_FOLDER = 'compose run --rm --no-deps -T queue mkdir -p /srv/journal/driver-stdio/demo-sockets';

    /**
     * The start of every service but the front door and the one that shares its network.
     */
    private const string UP_BEHIND_DOOR = 'compose up -d --remove-orphans app postgres reverb scheduler queue'
        .' background hooks tunnel artifact-viewer';

    private const string AGENT_DAEMON_ANEW = 'compose up -d --no-deps --force-recreate --wait --wait-timeout 600'
        .' agent-docker';

    private const string SIGNALS_ANEW = 'compose up -d --no-deps --force-recreate --wait --wait-timeout 600 signals';

    private const string NEW_RELEASE_MIGRATE = 'compose run --rm app php artisan migrate --force';

    private const string PENDING_LOOK = 'compose run --rm --no-deps -T app php artisan migrate:status --pending=1';

    private const string BESIDE_CHECK = 'compose run --rm --no-deps -T app php artisan journal:migrations-can-roll';

    private const string BESIDE_MIGRATE = 'compose run --rm --no-deps -T app php artisan migrate --force';

    /**
     * The sample compose check release.
     */
    private const string RELEASE_CHECK = 'compose run --rm app php artisan journal:check-release --agent-images';

    private const string RUNNING_UPDATE = 'Another update is running';

    private const string STOPPED_UPDATE = 'An earlier update stopped at: migrate abc';

    private const string NO_ANSWER = 'core.terminal_texts.update.journal_silent';

    private const string IMAGE_RESTORE = 'tag journal-fake-web:previous journal-fake-web';

    private const string APP_STOPPED = 'service "app" is not running';

    private const string MAINTENANCE_ON = 'compose exec -T app php artisan down';

    private const string MAINTENANCE_OFF = 'compose exec -T app php artisan up';

    private const string WRITERS_STOPPED = 'stop journal-fake-queue-1 journal-fake-hooks-1 journal-fake-old-worker-1';

    private const string APP_RESTARTED = 'compose restart --no-deps app';

    private const string ROLL_APP = 'compose up -d --no-deps --no-recreate --scale app=2 app';

    private const string DATABASE_BACK = 'core.terminal_texts.update.database_back';

    /**
     * What each statement of the journal to Postgres itself is asked with.
     */
    private const string ASK_POSTGRES = 'compose exec -T -e PGOPTIONS=--client-min-messages=warning postgres'
        .' psql -q -X -v ON_ERROR_STOP=1 -U journal -d postgres -c ';

    private const string OLD_APP = '1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d7e8f9a0b1c2d3e4f5a6b7c8d9e0f1a2b';

    private const string PIN_APP = 'compose exec -T -e JOURNAL_APP_HOST=';

    private const string RELOAD_APP = ' web caddy reload --address unix//run/journal-caddy.sock'
        .' --config - --adapter caddyfile';

    private const string NEW_APP_UNHEALTHY = 'The new version did not start correctly.';

    private RecordedDocker|null $docker = null;

    private ReleaseRepository|null $repository = null;

    private string $installedCommit = '';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_nothing_is_built_or_restarted_when_the_installation_is_at_the_branch_tip(): void
    {
        $this->installation();

        $calls = count($this->docker()->calls());

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString($this->installedCommit, $run->output);

        $this->assertSame([self::DOCKER_VERSION_LOOK], array_slice($this->docker()->calls(), $calls));

        $this->assertSame($this->installedCommit, $this->commitFile());
    }

    public function test_docker_builds_the_images_and_the_commit_moves_after_the_journal_returns(): void
    {
        $this->installation();

        $before = count($this->docker()->calls());

        File::ensureDirectoryExists($this->folder().'/storage', 0777);

        file_put_contents($this->folder().'/storage/keep.txt', 'mine');

        $settings = (string) file_get_contents($this->folder().'/.env');
        $tip = $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $calls = array_slice($this->docker()->calls(), $before);

        $this->assertContains(self::COMPOSE_BUILD, $calls);
        $this->assertSame($tip, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/new.txt');
        $this->assertFileDoesNotExist($this->folder().'/services/web/old.txt');
        $this->assertSame('mine', file_get_contents($this->folder().'/storage/keep.txt'));
        $this->assertSame($settings, file_get_contents($this->folder().'/.env'));
        $this->assertDirectoryDoesNotExist($this->folder().'/.update/work');
    }

    public function test_an_update_gives_play_a_port_and_makes_the_front_door_anew_for_it(): void
    {
        $this->installation('rolling-door', 'rolling-release');

        $file = $this->folder().'/.env';

        File::put($file, preg_replace('/^JOURNAL_PLAY_PORT=.*\n/m', '', File::get($file)));
        $this->docker()->respondOnceFrom($this->recording('updated'), 'compose ps -q app');
        $this->publishWebChange();

        $run = $this->update(['JOURNAL_FIRST_PLAY_PORT' => (string) $this->freePort()]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertMatchesRegularExpression('/^JOURNAL_PLAY_PORT=\d+$/m', File::get($file));
        $this->assertCount(1, preg_grep('/^compose up .* web$/', $this->docker()->calls()));
    }

    public function test_an_update_leaves_play_off_where_its_port_is_set_empty(): void
    {
        $this->installation();

        $file = $this->folder().'/.env';

        File::put($file, preg_replace('/^JOURNAL_PLAY_PORT=.*$/m', 'JOURNAL_PLAY_PORT=', File::get($file)));

        $this->callsOfUpdate();

        $this->assertStringContainsString("JOURNAL_PLAY_PORT=\n", File::get($file));
    }

    public function test_an_update_keeps_the_websocket_key_an_installation_has(): void
    {
        $this->installation();

        $file = $this->folder().'/.env';
        $own = str_replace('REVERB_APP_KEY=journal6', 'REVERB_APP_KEY=own-key', (string) file_get_contents($file));

        file_put_contents($file, $own);

        $this->callsOfUpdate();

        $this->assertStringContainsString("\nREVERB_APP_KEY=own-key\n", (string) file_get_contents($file));
        $this->assertStringContainsString("\nVITE_REVERB_APP_KEY=own-key\n", (string) file_get_contents($file));
    }

    public function test_the_releases_of_plugins_are_copied_before_the_app_is_replaced(): void
    {
        $this->installation();

        $calls = $this->callsOfUpdate();

        $copy = array_search('compose exec -T app sh -s', $calls, true);

        $this->assertIsInt($copy);
        $this->assertGreaterThan(array_search(self::COMPOSE_BUILD, $calls, true), $copy);

        $ups = preg_grep('/^compose up /', $calls);

        $this->assertNotSame([], $ups);
        $this->assertLessThan(array_key_first($ups), $copy);
    }

    public function test_an_update_clears_the_images_and_build_files_of_every_earlier_version(): void
    {
        $this->installation('old-versions-cleared', 'uninstall-alone');

        $calls = $this->callsOfUpdate();

        $this->assertContains('image rm journal-fake-app:previous', $calls);
        $this->assertContains('image rm journal-fake-web:previous', $calls);
        $this->assertContains(self::IMAGE_PRUNE, $calls);
        $this->assertContains('image prune -f --filter label=journal.image=ready-made', $calls);
        $this->assertContains('builder prune -af --filter type=regular --filter until=1h', $calls);
    }

    public function test_an_update_removes_the_containers_in_its_group_that_are_no_service_of_the_journal(): void
    {
        $this->installation('stray-containers', 'old-versions-cleared', 'uninstall-alone');

        $removed = array_filter($this->callsOfUpdate(), static fn (string $call) => str_starts_with($call, 'rm -f '));

        $this->assertSame(['rm -f --volumes 3f1c0a9be2d4', 'rm -f --volumes 9e8d7c6b5a43'], array_values($removed));
    }

    public function test_beside_other_projects_only_build_files_unused_for_a_week_are_cleared(): void
    {
        $this->installation('old-versions-cleared', 'uninstall-shared');

        $this->assertContains('builder prune -af --filter type=regular --filter until=168h', $this->callsOfUpdate());
    }

    public function test_a_disk_without_room_is_cleared_first_and_then_refused_before_anything_changes(): void
    {
        $this->installation('docker-root', 'old-versions-cleared');

        $this->docker()->addExecutable('df', "#!/bin/sh\necho 'Filesystem 1024-blocks Used Available Capacity Mounted on'\necho '/dev/sda1 39000000 38000000 1000000 98% /'\n");

        $this->publishWebChange();

        $before = count($this->docker()->calls());
        $run = $this->update();
        $calls = array_slice($this->docker()->calls(), $before);

        $this->assertFalse($run->hasSucceeded());
        $this->assertContains(self::IMAGE_PRUNE, $calls);
        $this->assertNotContains(self::COMPOSE_BUILD, $calls);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');
    }

    public function test_the_update_script_of_the_new_release_does_the_update(): void
    {
        $this->installation();

        $script = str_replace("umask 077\n", "umask 077\n    echo new-script\n", $this->projectScript());

        $this->repository()->write('update.sh', $script);

        $tip = $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame(1, substr_count($run->output, 'new-script'));
        $this->assertWholeRelease($tip);
        $this->assertDirectoryDoesNotExist($this->folder().'/.update/lock');
    }

    public function test_a_release_whose_script_takes_no_update_over_is_installed_by_the_one_that_runs(): void
    {
        $this->installation();

        $this->repository()->write('update.sh', "#!/bin/sh\nexit 9\n");

        $tip = $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertWholeRelease($tip);
    }

    public function test_a_new_migration_runs_once_after_a_database_backup_and_before_the_services_restart(): void
    {
        $this->installation();

        $before = count($this->docker()->calls());

        $this->repository()->write('database/migrations/2026_12_11_000000_create_widgets_table.php', "<?php\n");

        $tip = $this->repository()->publish();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $calls = array_slice($this->docker()->calls(), $before);

        $dump = array_search(self::DUMP, $calls, true);
        $migrate = array_search(self::NEW_RELEASE_MIGRATE, $calls, true);
        $restart = array_search(self::COMPOSE_UP, $calls, true);
        $stopped = array_search(self::WRITERS_STOPPED, $calls, true);
        $drained = array_search(self::APP_RESTARTED, $calls, true);

        $this->assertIsInt($dump);
        $this->assertIsInt($stopped);
        $this->assertIsInt($drained);
        $this->assertGreaterThan($stopped, $drained);
        $this->assertGreaterThan($drained, $dump);
        $this->assertGreaterThan($dump, $migrate);
        $this->assertGreaterThan($migrate, $restart);
        $this->assertContains(self::DEMO_FOLDER, array_slice($calls, 0, $restart));
        $this->assertGreaterThan($restart, array_search(self::AGENT_IMAGE_BUILD, $calls, true));
        $this->assertSame(1, count(array_keys($calls, self::NEW_RELEASE_MIGRATE, true)));
        $this->assertSame($tip, $this->commitFile());

        $backups = glob($this->folder().'/backups/*.sql.gz');
        $text = (string) gzdecode((string) file_get_contents($backups[0] ?? ''));

        $this->assertCount(1, $backups);
        $this->assertStringContainsString(self::DATABASE_DUMP, $text);
    }

    public function test_an_update_that_holds_keeps_the_newest_five_dumps_and_what_else_lies_beside_them(): void
    {
        $this->installation();

        File::ensureDirectoryExists($this->folder().'/backups/projects');

        foreach (range(1, 6) as $day) {
            $dump = "{$this->folder()}/backups/2026010{$day}-100000-old.sql";

            file_put_contents($dump, 'dump');

            touch($dump, strtotime("2026-01-0{$day}"));
        }

        $this->publishWebChange();

        $this->assertTrue($this->update()->hasSucceeded());

        $kept = array_map(basename(...), glob($this->folder().'/backups/*.sql*'));

        $this->assertCount(5, $kept);
        $this->assertSame(range(3, 6), array_map(static fn (string $name): int => (int) $name[7], array_slice($kept, 0, 4)));
        $this->assertStringEndsWith('.sql.gz', $kept[4]);
        $this->assertDirectoryExists($this->folder().'/backups/projects');
    }

    public function test_an_update_while_work_runs_waits_and_then_changes_nothing_and_says_what_runs(): void
    {
        $this->installation('work-running');

        $before = count($this->docker()->calls());

        $this->publishWebChange();

        $run = $this->update(['JOURNAL_UPDATE_WORK_WAIT' => '0']);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString(self::RUNNING_WORK, $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');
        $this->assertNotContains(self::COMPOSE_UP, array_slice($this->docker()->calls(), $before));
    }

    public function test_every_file_of_the_new_release_is_readable_after_an_update(): void
    {
        $this->installation();

        $this->publishWebChange();

        $run = $this->update();
        $unreadable = array_filter(array_keys($this->repository()->publishedFiles()), $this->isUnreadableByOthers(...));

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame([], array_values($unreadable));
    }

    public function test_the_projects_folder_and_the_backups_stay_through_an_update(): void
    {
        $this->installation();

        mkdir($this->folder().'/projects/atlas', 0777, true);

        file_put_contents($this->folder().'/projects/atlas/notes.txt', "kept\n");

        $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame("kept\n", file_get_contents($this->folder().'/projects/atlas/notes.txt'));
    }

    public function test_an_update_gives_the_viewer_its_login_before_the_migration(): void
    {
        $this->installation();

        $before = count($this->docker()->calls());

        $this->repository()->write('database/migrations/2026_12_11_000000_create_widgets_table.php', "<?php\n");
        $this->repository()->publish();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $calls = array_slice($this->docker()->calls(), $before);
        $login = array_search('compose exec -T postgres psql -q -X -v ON_ERROR_STOP=1 -U journal -d postgres', $calls, true);

        $this->assertIsInt($login);
        $this->assertGreaterThan($login, array_search(self::NEW_RELEASE_MIGRATE, $calls, true));
        $this->assertFileExists($this->folder().'/storage/installation/artifact-viewer-password');

        $this->assertMatchesRegularExpression(
            '/^COMPOSE_PROFILES=([a-z]+,)*artifact-sharing$/m',
            file_get_contents($this->folder().'/.env'),
        );
    }

    public function test_an_update_with_a_cookie_for_a_whole_domain_changes_nothing(): void
    {
        $this->installation();

        file_put_contents($this->folder().'/.env', "SESSION_DOMAIN=.example.com\n", FILE_APPEND);

        $before = $this->commitFile();

        $this->publishWebChange();

        $run = $this->update();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame($before, $this->commitFile());
    }

    public function test_an_update_lets_a_journal_on_a_server_take_live_updates_from_any_address_it_is_reached_at(): void
    {
        $this->installation();

        $settingsFile = $this->folder().'/.env';
        $settings = (string) file_get_contents($settingsFile);
        $serverSettings = str_replace('JOURNAL_ON_SERVER=no', 'JOURNAL_ON_SERVER=yes', $settings);

        file_put_contents($settingsFile, $serverSettings);

        $this->publishWebChange();

        $run = $this->update();
        $updated = (string) file_get_contents($settingsFile);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('REVERB_ALLOWED_ORIGINS=*', $updated);
    }

    public function test_an_update_puts_a_journal_that_ran_in_development_mode_into_production(): void
    {
        $this->installation();

        $settingsFile = $this->folder().'/.env';

        $installed = str_replace('JOURNAL_ON_SERVER=no', 'JOURNAL_ON_SERVER=yes', (string) file_get_contents($settingsFile));

        file_put_contents($settingsFile, "{$installed}APP_ENV=local\nAPP_DEBUG=true\n");

        $this->publishWebChange();

        $run = $this->update();
        $updated = (string) file_get_contents($settingsFile);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString("APP_ENV=production\n", $updated);
        $this->assertStringNotContainsString('APP_ENV=local', $updated);
        $this->assertStringNotContainsString('APP_DEBUG=true', $updated);
        $this->assertMatchesRegularExpression('/^JOURNAL_SETUP_CODE=[0-9a-f]{16}$/m', $updated);
    }

    public function test_an_update_makes_the_backups_folder_the_rootless_agent_daemon_writes_in(): void
    {
        $this->installation();

        $this->publishWebChange();

        $run = $this->update();

        $backups = $this->folder().'/backups/projects';
        $isTheDaemons = fileowner($backups) === 1000 || (fileperms($backups) & 0777) === 0777;

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertTrue($isTheDaemons);
    }

    public function test_the_projects_folder_and_the_backups_stay_when_a_failed_update_restores_the_old_release(): void
    {
        $this->installation();

        $this->docker()->respondOnceFrom($this->recording('build-failed'), self::COMPOSE_BUILD);

        mkdir($this->folder().'/projects/atlas', 0777, true);

        File::ensureDirectoryExists($this->folder().'/backups/projects', 0777);

        file_put_contents($this->folder().'/projects/atlas/notes.txt', "kept\n");
        file_put_contents($this->folder().'/backups/projects/b1.tar.age', "kept\n");

        $this->publishWebChange();

        $run = $this->update();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame("kept\n", file_get_contents($this->folder().'/projects/atlas/notes.txt'));
        $this->assertSame("kept\n", file_get_contents($this->folder().'/backups/projects/b1.tar.age'));
    }

    public function test_an_update_from_an_earlier_release_makes_the_new_folders_and_leaves_the_earlier_one(): void
    {
        $this->installation();

        $updates = $this->folder().'/storage/installation/updates';

        File::ensureDirectoryExists($updates);

        file_put_contents("{$updates}/auto", "on\n");
        file_put_contents("{$updates}/status", "result=updated\n");

        $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertDirectoryExists($this->folder().'/storage/installation/requests');
        $this->assertDirectoryExists($this->folder().'/storage/installation/reports');
        $this->assertSame("on\n", file_get_contents("{$updates}/auto"));
        $this->assertSame("result=updated\n", file_get_contents("{$updates}/status"));
    }

    public function test_a_program_built_from_other_sources_stops_the_update_while_the_old_one_serves(): void
    {
        $this->installation('programs-built');

        $this->publishPrograms($this->repository(), $this->docker()->home);
        $this->publishWebChange();

        $other = 'hooks '.str_repeat('0', 64)."\n";
        $this->docker()->respond($this->questionToHooksImage('journal-fake-hooks'), $other);

        $before = count($this->docker()->calls());
        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString(
            str_replace(':program', 'hooks', $this->terminalText('update.program_other_sources')),
            $run->errorOutput,
        );
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');

        $calls = array_slice($this->docker()->calls(), $before);

        $this->assertNotContains(self::COMPOSE_UP, $calls);
        $this->assertNotContains(self::MAINTENANCE_ON, $calls);
    }

    #[TestWith([true], 'built from the release')]
    #[TestWith([false], 'from before it could say')]
    public function test_the_update_goes_on_with_programs_that_are_the_release_or_cannot_say(bool $isSaying): void
    {
        $this->installation('programs-built');

        $digest = $this->publishPrograms($this->repository(), $this->docker()->home);
        $tip = $this->publishWebChange();

        $answer = $isSaying ? "hooks {$digest}\n" : '';
        $this->docker()->respond($this->questionToHooksImage('journal-fake-hooks'), $answer);

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame($tip, $this->commitFile());
    }

    public function test_a_failed_build_keeps_the_old_release_and_shows_what_docker_says(): void
    {
        $this->installation();

        $this->docker()->respondOnceFrom($this->recording('build-failed'), self::COMPOSE_BUILD);

        $before = count($this->docker()->calls());

        $this->publishWebChange();

        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('web', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');
        $this->assertFileDoesNotExist($this->folder().'/services/web/new.txt');

        $calls = array_slice($this->docker()->calls(), $before);

        $this->assertNotContains(self::COMPOSE_UP, $calls);
        $this->assertNotContains(self::NEW_RELEASE_MIGRATE, $calls);
    }

    public function test_a_release_whose_own_check_finds_a_fault_is_refused_while_the_old_one_serves(): void
    {
        $this->installation('release-refused');

        $before = count($this->docker()->calls());

        $this->publishWebChange();

        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('broken.json', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');

        $calls = array_slice($this->docker()->calls(), $before);

        $this->assertContains(self::RELEASE_CHECK, $calls);
        $this->assertNotContains(self::MAINTENANCE_ON, $calls);
        $this->assertNotContains(self::NEW_RELEASE_MIGRATE, $calls);
    }

    public function test_agent_images_that_cannot_be_made_stop_the_update_while_the_old_one_serves(): void
    {
        $this->installation('agent-images-refused');

        $before = count($this->docker()->calls());

        $this->publishWebChange();

        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('journal-image:claude', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');

        $calls = array_slice($this->docker()->calls(), $before);

        $this->assertContains(self::RELEASE_CHECK, $calls);
        $this->assertNotContains(self::MAINTENANCE_ON, $calls);
        $this->assertNotContains(self::NEW_RELEASE_MIGRATE, $calls);
    }

    public function test_a_failed_migration_keeps_the_commit_and_says_where_the_backup_is(): void
    {
        $this->installation('migration-failed');

        $this->repository()->write('database/migrations/2026_12_11_000000_create_widgets_table.php', "<?php\n");
        $this->repository()->publish();

        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString($this->folder().'/backups', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileDoesNotExist($this->folder().'/database/migrations/2026_12_11_000000_create_widgets_table.php');
        $this->assertCount(1, glob($this->folder().'/backups/*.sql.gz'));
        $this->assertNotContains(self::COMPOSE_UP, array_slice($this->docker()->calls(), 3));
    }

    public function test_a_failed_migration_keeps_the_newest_five_dumps_its_own_among_them(): void
    {
        $this->installation('migration-failed', 'database-restored');

        File::ensureDirectoryExists($this->folder().'/backups');

        foreach (range(1, 5) as $day) {
            $dump = "{$this->folder()}/backups/2026010{$day}-100000-old.sql";

            file_put_contents($dump, 'dump');

            touch($dump, strtotime("2026-01-0{$day}"));
        }

        $this->publishWebChange();

        $this->assertSame(1, $this->update()->exitCode);

        $this->assertCount(5, File::glob($this->folder().'/backups/*.sql*'));
        $this->assertCount(1, File::glob($this->folder().'/backups/*.sql.gz'));
        $this->assertFileDoesNotExist($this->folder().'/backups/20260101-100000-old.sql');
    }

    public function test_a_failed_migration_gives_the_old_release_the_database_it_left(): void
    {
        $this->installation('migration-failed', 'database-restored');

        $this->publishWebChange();

        $run = $this->update();
        $calls = $this->docker()->calls();

        $migrated = array_search(self::NEW_RELEASE_MIGRATE, $calls, true);
        $kept = array_search(self::ASK_POSTGRES.'ALTER DATABASE "journal" RENAME TO "journal_failed"', $calls, true);
        $restored = array_search(self::ASK_POSTGRES.'ALTER DATABASE "journal_restored" RENAME TO "journal"', $calls, true);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString(__(self::DATABASE_BACK), $run->errorOutput);
        $this->assertGreaterThan($migrated, $kept);
        $this->assertGreaterThan($kept, $restored);

        $starts = array_keys($calls, self::COMPOSE_UP, true);
        $restarted = array_pop($starts);

        $this->assertIsInt($restarted);
        $this->assertGreaterThan($restored, $restarted);
        $this->assertGreaterThan($restarted, array_search(self::MAINTENANCE_OFF, $calls, true));
        $this->assertGreaterThan($restored, array_search('compose restart connections', $calls, true));

        $made = array_find_key($calls, static fn (string $call): bool => str_contains($call, 'CREATE ROLE "journal_hooks"'));

        $this->assertGreaterThan($migrated, $made);
        $this->assertLessThan($kept, $made);
    }

    public function test_a_database_that_cannot_be_put_back_says_where_its_dump_is(): void
    {
        $this->installation('migration-failed');

        $this->publishWebChange();

        $texts = $this->folder().'/test-texts.tsv';

        File::put($texts, "update.database_back\tdatabase-status=restored\nupdate.database_not_back\tbackup-file=:file\n");

        $run = $this->update(['JOURNAL_TEXTS' => $texts]);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringNotContainsString('database-status=restored', $run->errorOutput);

        $backups = File::glob($this->folder().'/backups/*.sql.gz');

        $this->assertCount(1, $backups);
        $this->assertStringContainsString($backups[0], $run->errorOutput);
    }

    public function test_a_failed_database_restore_holds_work_until_the_next_update_restores_it(): void
    {
        $this->installation('database-restored');

        $this->docker()->respondOnceFrom($this->recording('migration-failed'), self::NEW_RELEASE_MIGRATE);

        $drop = self::ASK_POSTGRES.'DROP DATABASE IF EXISTS "journal_restored"';

        $this->docker()->respondOnceFrom($this->recording('database-restore-failed'), $drop);
        $this->docker()->respondOnceFrom($this->recording('database-restore-failed'), $drop);

        $this->publishWebChange();

        $before = count($this->docker()->calls());
        $failed = $this->update();
        $calls = array_slice($this->docker()->calls(), $before);
        $marker = $this->folder().'/.update/work/dump';
        $backups = File::glob($this->folder().'/backups/*.sql.gz');

        $this->assertSame(1, $failed->exitCode);
        $this->assertNotContains(self::MAINTENANCE_OFF, $calls);
        $this->assertCount(1, $backups);
        $this->assertSame($backups[0], trim(File::get($marker)));

        $before = count($this->docker()->calls());
        $retry = $this->update();
        $calls = array_slice($this->docker()->calls(), $before);

        $this->assertSame(1, $retry->exitCode);
        $this->assertNotContains(self::MAINTENANCE_OFF, $calls);
        $this->assertSame($backups[0], trim(File::get($marker)));

        $before = count($this->docker()->calls());
        $next = $this->update();
        $calls = array_slice($this->docker()->calls(), $before);
        $restored = array_search(self::ASK_POSTGRES.'ALTER DATABASE "journal_restored" RENAME TO "journal"', $calls, true);
        $released = array_search(self::MAINTENANCE_OFF, $calls, true);

        $this->assertTrue($next->hasSucceeded(), $next->errorOutput);
        $this->assertIsInt($restored);
        $this->assertIsInt($released);
        $this->assertGreaterThan($restored, $released);
        $this->assertFileDoesNotExist($marker);
    }

    public function test_an_update_cut_off_while_the_database_migrates_puts_it_back_on_the_next_run(): void
    {
        $this->installation('database-restored');

        $this->publishWebChange();

        $this->docker()->cutAt(self::NEW_RELEASE_MIGRATE);

        $this->update();

        $next = $this->update();

        $this->assertTrue($next->hasSucceeded(), $next->errorOutput);
        $this->assertStringContainsString(__(self::DATABASE_BACK), $next->errorOutput);
    }

    public function test_an_update_started_while_another_runs_returns_busy_and_does_nothing(): void
    {
        $this->installation();

        $calls = count($this->docker()->calls());

        $this->publishWebChange();

        mkdir($this->folder().'/.update/lock', 0777, true);

        file_put_contents($this->folder().'/.update/lock/pid', (string) getmypid());

        $run = $this->update();

        $this->assertSame(3, $run->exitCode);
        $this->assertStringContainsString(self::RUNNING_UPDATE, $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertSame([self::DOCKER_VERSION_LOOK], array_slice($this->docker()->calls(), $calls));
        $this->assertFileExists($this->folder().'/.update/lock/pid');
    }

    public function test_a_lock_left_by_a_dead_update_is_taken_over_and_its_phase_reported(): void
    {
        $this->installation();

        $this->publishWebChange();

        mkdir($this->folder().'/.update/lock', 0777, true);

        file_put_contents($this->folder().'/.update/lock/pid', (string) $this->deadProcessId());
        file_put_contents($this->folder().'/.update/lock/phase', 'migrate abc');

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString(self::STOPPED_UPDATE, $run->output);
        $this->assertNotSame($this->installedCommit, $this->commitFile());
    }

    public function test_a_download_that_fails_changes_nothing(): void
    {
        $this->installation();

        $calls = count($this->docker()->calls());

        $this->repository()->unpublish();

        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('Try again', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());

        $this->assertSame([self::DOCKER_VERSION_LOOK], array_slice($this->docker()->calls(), $calls));

        $this->assertFileExists($this->folder().'/services/web/old.txt');
    }

    public function test_a_private_repository_and_package_come_with_the_key_of_the_journal_which_stays_nowhere(): void
    {
        $this->installation();

        $github = PrivateGithub::in($this->docker());
        $tip = $this->publishWebChange();

        $github->connectJournal();

        $run = $this->update(['JOURNAL_REPOSITORY' => PrivateGithub::ADDRESS]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame($tip, $this->commitFile());
        $this->assertTrue($github->hasBuiltWithKey());
        $this->assertFalse(PrivateGithub::isKeyIn($run->output.$run->errorOutput));
        $this->assertSame([], $github->filesWithKey());
    }

    public function test_a_private_repository_without_a_connected_account_changes_nothing_and_says_to_connect_github(): void
    {
        $this->installation();

        PrivateGithub::in($this->docker());

        $this->publishWebChange();

        $run = $this->update(['JOURNAL_REPOSITORY' => PrivateGithub::ADDRESS]);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('Connect GitHub', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');
    }

    public function test_a_journal_that_does_not_answer_after_the_update_keeps_the_new_release(): void
    {
        $this->installation('update-unhealthy', 'database-restored');

        $tip = $this->publishWebChange();

        $run = $this->update(['JOURNAL_UPDATE_WAIT' => '2']);

        $this->assertSame(1, $run->exitCode);

        $this->assertStringNotContainsString(
            __(self::DATABASE_BACK),
            $run->errorOutput,
            'Work it took since would be lost.',
        );

        $noAnswer = Str::before(__(self::NO_ANSWER), ':port');

        $this->assertStringContainsString($noAnswer, $run->errorOutput);
        $this->assertSame($tip, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/new.txt');
        $this->assertNotContains(self::IMAGE_RESTORE, $this->docker()->calls());
    }

    public function test_a_failed_service_start_keeps_the_new_release_and_retries_without_restoring_the_backup(): void
    {
        $this->installation('database-restored');

        $this->docker()->respondOnceFrom($this->recording('update-services-failed'), self::COMPOSE_UP);

        $tip = $this->publishWebChange();

        $failed = $this->update();

        $this->assertSame(1, $failed->exitCode);
        $this->assertSame($tip, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/new.txt');

        $retried = $this->update();

        $this->assertTrue($retried->hasSucceeded(), $retried->errorOutput);
        $this->assertWholeRelease($tip);

        $calls = $this->docker()->calls();

        $this->assertNotContains(self::ASK_POSTGRES.'ALTER DATABASE "journal" RENAME TO "journal_failed"', $calls);
        $this->assertNotContains(self::IMAGE_RESTORE, $calls);
        $this->assertCount(1, array_keys($calls, self::NEW_RELEASE_MIGRATE, true));
    }

    public function test_every_service_using_the_app_image_checks_the_same_maintenance_store(): void
    {
        $compose = Yaml::parseFile(dirname(__DIR__, 2).'/compose.yaml');
        $appImage = $compose['services']['app']['image'];

        foreach ($compose['services'] as $name => $service) {
            if (($service['image'] ?? '') !== $appImage) {
                continue;
            }

            $environment = $service['environment'];

            $this->assertSame('cache', $environment['APP_MAINTENANCE_DRIVER'], $name);
            $this->assertSame('redis', $environment['APP_MAINTENANCE_STORE'], $name);
            $this->assertNotContains('--sleep=0', $service['command'] ?? [], $name);
        }
    }

    public function test_changed_network_rules_make_the_agent_daemon_anew_before_work_is_taken_again(): void
    {
        $this->installation();

        $this->repository()->write('installer/helm/journal/files/lib/agents-network.sh', "# closed\n");

        $calls = $this->callsOfUpdate();
        $anew = array_search(self::AGENT_DAEMON_ANEW, $calls, true);

        $this->assertIsInt($anew);
        $this->assertGreaterThan(array_search(self::COMPOSE_UP, $calls, true), $anew);
        $this->assertGreaterThan($anew, array_search(self::MAINTENANCE_OFF, $calls, true));
        $this->assertNotContains(self::SIGNALS_ANEW, $calls);
    }

    public function test_a_changed_start_of_the_signals_makes_only_their_service_anew(): void
    {
        $this->installation();

        $this->repository()->write('.docker/signals/start.sh', "# changed\n");

        $calls = $this->callsOfUpdate();

        $this->assertContains(self::SIGNALS_ANEW, $calls);
        $this->assertNotContains(self::AGENT_DAEMON_ANEW, $calls);
    }

    public function test_an_update_that_changes_no_mounted_file_makes_no_service_anew(): void
    {
        $this->installation();

        $calls = $this->callsOfUpdate();

        $this->assertNotContains(self::AGENT_DAEMON_ANEW, $calls);
        $this->assertNotContains(self::SIGNALS_ANEW, $calls);
    }

    public function test_a_silent_new_release_keeps_its_agent_daemon_network_rules(): void
    {
        $this->installation('update-unhealthy', 'database-restored');

        $this->repository()->write('installer/helm/journal/files/lib/agents-network.sh', "# closed\n");
        $this->publishWebChange();

        $run = $this->update(['JOURNAL_UPDATE_WAIT' => '2']);
        $anew = str_replace('600', '2', self::AGENT_DAEMON_ANEW);

        $this->assertSame(1, $run->exitCode);
        $this->assertCount(1, array_keys($this->docker()->calls(), $anew, true));
    }

    public function test_the_new_app_responds_beside_the_old_one_before_the_old_one_stops(): void
    {
        $this->installation();

        $before = count($this->docker()->calls());

        $this->publishWebChange();

        $run = $this->update();
        $calls = array_values(array_slice($this->docker()->calls(), $before));

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $rolled = array_search(self::ROLL_APP, $calls, true);
        $handedOver = array_search('exec '.self::OLD_APP.' php artisan journal:hand-over', $calls, true);
        $stopped = array_search('stop '.self::OLD_APP, $calls, true);
        $started = array_search(self::COMPOSE_UP, $calls, true);

        $this->assertIsInt($rolled);
        $this->assertGreaterThan($rolled, $handedOver);
        $this->assertGreaterThan($handedOver, $stopped);
        $this->assertGreaterThan($stopped, $started);
        $this->assertContains('rm --volumes '.self::OLD_APP, $calls);
    }

    public function test_a_rolling_update_switches_traffic_only_after_the_candidate_is_healthy(): void
    {
        $this->installation('rolling-release');

        $docker = $this->docker();

        $docker->respondOnceFrom($this->recording('updated'), 'compose ps -q app');

        $tip = $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertWholeRelease($tip);

        $calls = $docker->calls();
        $pinned = array_search(self::PIN_APP.'journal-fake-app-1'.self::RELOAD_APP, $calls, true);
        $ready = array_search(self::ROLL_APP, $calls, true);
        $switched = array_search(self::PIN_APP.'journal-fake-app-2'.self::RELOAD_APP, $calls, true);
        $drained = array_search('stop '.self::OLD_APP, $calls, true);

        $this->assertIsInt($pinned);
        $this->assertIsInt($ready);
        $this->assertIsInt($switched);
        $this->assertIsInt($drained);
        $this->assertGreaterThan($pinned, $ready);
        $this->assertGreaterThan($ready, $switched);
        $this->assertGreaterThan($switched, $drained);
        $this->assertContains(self::DEMO_FOLDER, array_slice($calls, 0, $ready));
        $this->assertNotContains(self::MAINTENANCE_ON, $calls);
        $this->assertNotContains(self::NEW_RELEASE_MIGRATE, $calls);
        $this->assertNotContains(self::COMPOSE_UP, $calls);
        $this->assertContains('compose up -d --no-deps --no-recreate agent-docker', $calls);
    }

    public function test_a_rolling_update_replaces_the_workers_without_a_moment_without_one(): void
    {
        $this->installation('rolling-release');

        $docker = $this->docker();

        $docker->respondOnceFrom($this->recording('updated'), 'compose ps -q app');

        $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $calls = $docker->calls();

        foreach (['background', 'queue'] as $service) {
            $old = "journal-fake-{$service}-1";

            $this->assertContains("stop {$old}", $calls);
            $this->assertSame(1, $this->fewestRunning($calls, $service, $old), $service);
        }

        $this->assertContains('compose up -d --no-deps scheduler', $calls);
    }

    public function test_an_update_that_holds_requests_never_makes_the_front_door_anew(): void
    {
        $this->installation('rolling-door', 'rolling-release');
        $this->changeTheAgentDaemon();
        $this->repository()->write('.docker/web/Caddyfile', ":54700 {\n}\n");

        $calls = $this->callsOfRollingUpdate();
        $loaded = array_search(self::PIN_APP.'app'.self::RELOAD_APP, $calls, true);

        $this->assertContains(self::MAINTENANCE_ON, $calls);
        $this->assertContains(self::UP_BEHIND_DOOR, $calls);
        $this->assertContains('compose up -d --no-deps signals', $calls);
        $this->assertEmpty(preg_grep('/^compose up .* web( |$)/', $calls));
        $this->assertNotContains(self::COMPOSE_UP, $calls);
        $this->assertIsInt($loaded);
        $this->assertGreaterThan($loaded, array_search(self::MAINTENANCE_OFF, $calls, true));
    }

    #[TestWith(["FROM caddy:2.12\n"], 'a new Caddy')]
    #[TestWith(["FROM caddy:2.11\nLABEL journal.definition=2\n"], 'a raised label')]
    public function test_an_update_that_holds_requests_makes_a_new_front_door_anew(string $dockerfile): void
    {
        $this->installation('rolling-door', 'rolling-release');
        $this->changeTheAgentDaemon();
        $this->repository()->write('.docker/web/Dockerfile', $dockerfile);

        $calls = $this->callsOfRollingUpdate();

        $this->assertContains(self::COMPOSE_UP, $calls);
        $this->assertNotContains(self::UP_BEHIND_DOOR, $calls);
    }

    public function test_a_front_door_with_a_new_definition_is_made_anew_while_requests_are_held(): void
    {
        $this->installation('rolling-door', 'rolling-release');

        $this->changeTheAgentDaemon();
        $this->changeDefinition('web');

        $this->repository()->write('.docker/web/Caddyfile', ":54700 {\n}\n");

        $this->assertContains(self::COMPOSE_UP, $this->callsOfRollingUpdate());
    }

    public function test_a_failed_start_behind_the_front_door_brings_the_old_services_back_around_it(): void
    {
        $this->installation('rolling-door', 'rolling-release', 'database-restored');

        $this->changeTheAgentDaemon();

        $crashed = $this->recording('app-crashed');

        $this->docker()->respondOnceFrom($this->recording('updated'), 'compose ps -q app');
        $this->docker()->respondOnceFrom($crashed, self::ROLL_APP);
        $this->docker()->respondOnceFrom($crashed, self::ROLL_APP);

        $this->publishWebChange();

        $run = $this->update();
        $calls = $this->docker()->calls();

        $this->assertSame(1, $run->exitCode);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertContains(self::UP_BEHIND_DOOR, $calls);
        $this->assertNotContains(self::COMPOSE_UP, $calls);
        $this->assertContains(self::MAINTENANCE_OFF, $calls);
    }

    public function test_new_settings_of_the_front_door_load_into_the_one_that_runs(): void
    {
        $this->installation('rolling-door', 'rolling-release');

        $this->repository()->write('.docker/web/Caddyfile', ":54700 {\n}\n");
        $this->repository()->write('.docker/web/artifact-view.html', "after\n");

        $calls = $this->callsOfRollingUpdate();

        $this->assertContains(self::PIN_APP.'journal-fake-app-2'.self::RELOAD_APP, $calls);
        $this->assertContains('compose cp .docker/web/artifact-view.html web:/srv/artifact-view/artifact-view.html', $calls);
        $this->assertEmpty(preg_grep('/^compose up .* web$/', $calls));
        $this->assertNotContains(self::MAINTENANCE_ON, $calls);
    }

    public function test_a_front_door_on_another_base_is_made_anew_after_the_new_app_and_nothing_holds(): void
    {
        $this->installation('rolling-door', 'rolling-release');

        $this->repository()->write('.docker/web/Dockerfile', "FROM caddy:2.12\n");

        $calls = $this->callsOfRollingUpdate();

        $made = array_search('compose up -d --no-deps --timeout 2 --wait --wait-timeout 600 web', $calls, true);

        $this->assertIsInt($made);
        $this->assertGreaterThan(array_search(self::ROLL_APP, $calls, true), $made);
        $this->assertGreaterThan($made, array_search('stop '.self::OLD_APP, $calls, true));
        $this->assertContains('compose up -d --no-deps --force-recreate signals', $calls);
        $this->assertNotContains(self::MAINTENANCE_ON, $calls);
    }

    #[TestWith(['hooks'], 'the program for hooks')]
    #[TestWith(['tunnel'], 'the tunnel')]
    #[TestWith(['artifact-viewer'], 'the viewer')]
    public function test_a_changed_service_beside_the_app_runs_twice_before_the_old_one_stops(string $service): void
    {
        $this->installation('rolling-door', 'rolling-release');

        $look = "compose --project-directory . -f @ANY@ config --hash {$service}";

        $this->docker()->respondOnceFrom($this->recording('definition-before'), $look);
        $this->docker()->respond(explode(' ', $look), "{$service} after\n");

        $this->publishWebChange();

        $calls = $this->callsOfRollingUpdate();

        $doubled = array_search(
            "compose up -d --no-deps --no-recreate --scale {$service}=2 {$service}",
            $calls,
            true,
        );

        $this->assertIsInt($doubled);
        $this->assertGreaterThan($doubled, array_search("stop journal-fake-{$service}-1", $calls, true));
        $this->assertNotContains(self::MAINTENANCE_ON, $calls);
    }

    public function test_a_changed_server_of_the_live_connection_is_made_anew_and_never_doubled(): void
    {
        $this->installation('rolling-door', 'rolling-release');

        $look = 'compose --project-directory . -f @ANY@ config --hash reverb';

        $this->docker()->respondOnceFrom($this->recording('definition-before'), $look);
        $this->docker()->respond(explode(' ', $look), "reverb after\n");

        $this->publishWebChange();

        $calls = $this->callsOfRollingUpdate();

        $this->assertContains('compose up -d --no-deps reverb', $calls);
        $this->assertEmpty(preg_grep('/--scale reverb=/', $calls));
    }

    public function test_an_interruption_after_rolling_cutover_finishes_the_committed_release(): void
    {
        $this->installation('rolling-release');

        $docker = $this->docker();

        $docker->respondOnceFrom($this->recording('updated'), 'compose ps -q app');

        $docker->cutAt('stop '.self::OLD_APP);

        $tip = $this->publishWebChange();

        $cut = $this->update();

        $this->assertFalse($cut->hasSucceeded());
        $this->assertSame($tip, $this->commitFile());

        $resumed = $this->update();

        $this->assertTrue($resumed->hasSucceeded(), $resumed->errorOutput);
        $this->assertWholeRelease($tip);
        $this->assertNotContains(self::IMAGE_RESTORE, $docker->calls());
        $this->assertCount(1, array_keys($docker->calls(), self::ROLL_APP, true));
    }

    public function test_a_failed_rolling_candidate_leaves_the_old_app_serving(): void
    {
        $this->installation('rolling-release');

        $docker = $this->docker();
        $failedStart = $this->recording('app-crashed');

        $docker->respondOnceFrom($this->recording('updated'), 'compose ps -q app');
        $docker->respondOnceFrom($failedStart, self::ROLL_APP);
        $docker->respondOnceFrom($failedStart, self::ROLL_APP);

        $this->publishWebChange();

        $run = $this->update(['JOURNAL_UPDATE_WAIT' => '600']);

        $this->assertSame(1, $run->exitCode);
        $this->assertSame($this->installedCommit, $this->commitFile());

        $calls = $docker->calls();

        $this->assertCount(2, array_keys($calls, self::ROLL_APP, true));
        $this->assertContains('rm --volumes '.str_repeat('b', 64), $calls);
        $this->assertContains(self::PIN_APP.'app'.self::RELOAD_APP, $calls);
        $this->assertNotContains(self::PIN_APP.'journal-fake-app-2'.self::RELOAD_APP, $calls);
        $this->assertNotContains('stop '.self::OLD_APP, $calls);
        $this->assertNotContains(self::MAINTENANCE_ON, $calls);
    }

    public function test_pending_migrations_use_the_hold_even_with_a_reloadable_front_door(): void
    {
        $this->installation('rolling-release');

        $docker = $this->docker();

        $docker->respondOnceFrom($this->recording('updated'), 'compose ps -q app');
        $docker->respondOnceFrom($this->recording('updated'), 'compose ps -q app');

        $pending = $this->recording('pending-migration');

        $docker->respondOnceFrom($pending, self::PENDING_LOOK);
        $docker->respond(explode(' ', self::BESIDE_CHECK), exit: 1);

        $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $calls = $docker->calls();

        $this->assertContains(self::MAINTENANCE_ON, $calls);
        $this->assertContains(self::NEW_RELEASE_MIGRATE, $calls);
        $this->assertNotContains(self::PIN_APP.'journal-fake-app-2'.self::RELOAD_APP, $calls);
    }

    public function test_tables_the_old_release_can_live_with_change_while_it_serves_and_no_request_is_held(): void
    {
        $this->rollingWithMigrations();

        $tip = $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertWholeRelease($tip);

        $calls = $this->docker()->calls();
        $dumped = array_search(self::DUMP, $calls, true);
        $migrated = array_search(self::BESIDE_MIGRATE, $calls, true);
        $started = array_search(self::ROLL_APP, $calls, true);

        $this->assertIsInt($dumped);
        $this->assertIsInt($migrated);
        $this->assertGreaterThan($dumped, $migrated);
        $this->assertGreaterThan($migrated, $started);
        $this->assertNotContains(self::MAINTENANCE_ON, $calls);
        $this->assertNotContains(self::APP_RESTARTED, $calls);
        $this->assertCount(1, File::glob($this->folder().'/backups/*.sql.gz'));
    }

    public function test_a_failed_migration_beside_the_old_release_never_puts_the_backup_back(): void
    {
        $this->rollingWithMigrations();

        $failure = $this->recording('migration-failed');

        $this->docker()->respondOnceAs($failure, self::NEW_RELEASE_MIGRATE, self::BESIDE_MIGRATE);

        $this->publishWebChange();

        $run = $this->update();
        $calls = $this->docker()->calls();

        $this->assertSame(1, $run->exitCode);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertStringContainsString($this->folder().'/backups', $run->errorOutput);
        $this->assertStringNotContainsString(__(self::DATABASE_BACK), $run->errorOutput);
        $this->assertNotContains(self::ROLL_APP, $calls);
        $this->assertNotContains('stop '.self::OLD_APP, $calls);
        $this->assertNotContains(self::MAINTENANCE_ON, $calls);
        $this->assertEmpty(preg_grep('/ALTER DATABASE/', $calls));
        $this->assertCount(1, File::glob($this->folder().'/backups/*.sql.gz'));
    }

    public function test_an_update_cut_off_while_it_migrates_beside_the_old_release_leaves_the_database_alone(): void
    {
        $this->rollingWithMigrations();

        $this->docker()->respondOnceFrom($this->recording('updated'), 'compose ps -q app');

        $tip = $this->publishWebChange();

        $this->docker()->cutAt(self::BESIDE_MIGRATE);

        $this->assertFalse($this->update()->hasSucceeded());

        $next = $this->update();

        $this->assertTrue($next->hasSucceeded(), $next->errorOutput);
        $this->assertWholeRelease($tip);
        $this->assertStringNotContainsString(__(self::DATABASE_BACK), $next->errorOutput);
        $this->assertEmpty(preg_grep('/ALTER DATABASE/', $this->docker()->calls()));
    }

    /**
     * Installs a journal that can roll, whose next release has a migration the old release can live with.
     */
    private function rollingWithMigrations(): void
    {
        $this->installation('rolling-release');

        $docker = $this->docker();

        $docker->respondOnceFrom($this->recording('updated'), 'compose ps -q app');
        $docker->respondOnceFrom($this->recording('pending-migration'), self::PENDING_LOOK);
        $docker->respond(explode(' ', self::BESIDE_CHECK));
        $docker->respond(explode(' ', self::BESIDE_MIGRATE));
    }

    public function test_a_new_app_that_does_not_become_healthy_leaves_the_old_app_and_release_running(): void
    {
        $this->installation('app-unhealthy', 'database-restored');

        $this->publishWebChange();

        $run = $this->update(['JOURNAL_UPDATE_WAIT' => '2']);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString(self::NEW_APP_UNHEALTHY, $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');
        $this->assertContains('rm --volumes '.str_repeat('b', 64), $this->docker()->calls());
        $this->assertNotContains('stop '.self::OLD_APP, $this->docker()->calls());
        $this->assertStringContainsString(__(self::DATABASE_BACK), $run->errorOutput);
    }

    public function test_a_service_over_its_memory_threshold_fails_after_installing_without_restoring_the_old_release(): void
    {
        $this->installation('service-memory-limit');

        $tip = $this->publishWebChange();

        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertWholeRelease($tip);
        $this->assertNotContains(self::IMAGE_RESTORE, $this->docker()->calls());
        $this->assertStringNotContainsString(__(self::DATABASE_BACK), $run->errorOutput);
        $this->assertStringContainsString('Hook workers', $run->output);
        $this->assertStringContainsString('498073600', $run->output);
        $this->assertStringContainsString('508559360', $run->output);
        $this->assertStringContainsString('536870912', $run->output);

        $report = File::json($this->folder().'/storage/installation/reports/service-memory.json');

        $this->assertSame('background', $report['overLimit'][0]['service']);
        $this->assertSame(498073600, $report['overLimit'][0]['idleBytes']);
        $this->assertSame(536870912, $report['overLimit'][0]['limitBytes']);
    }

    public function test_a_new_app_that_fails_once_is_started_again_and_its_log_is_kept(): void
    {
        $this->installation('app-log');

        $this->docker()->respondOnceFrom($this->recording('app-crashed'), self::ROLL_APP);

        $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertCount(2, array_keys($this->docker()->calls(), self::ROLL_APP, true));
        $this->assertContains(self::APP_LOGS, $this->docker()->calls());
    }

    public function test_a_journal_that_cannot_say_whether_work_runs_stops_the_update_with_its_reason(): void
    {
        $this->installation('journal-stopped');

        $this->publishWebChange();

        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString(self::APP_STOPPED, $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');
    }

    public function test_work_that_still_runs_after_the_build_puts_the_old_release_back_while_the_journal_keeps_serving(): void
    {
        $this->installation('work-running');

        $this->publishWebChange();

        $run = $this->update(['JOURNAL_UPDATE_WORK_WAIT' => '0']);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString(self::RUNNING_WORK, $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');
        $this->assertNotContains(self::MAINTENANCE_ON, $this->docker()->calls());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function cuts(): array
    {
        return [
            'while the new files hold and an image builds' => [self::COMPOSE_BUILD],
            'while the database migrates' => [self::NEW_RELEASE_MIGRATE],
            'while the services restart' => [self::COMPOSE_UP],
            'while the committed release opens for work' => [self::MAINTENANCE_OFF],
        ];
    }

    #[DataProvider('cuts')]
    public function test_an_update_cut_off_ends_in_one_whole_version_on_the_next_run(string $call): void
    {
        $this->installation('database-restored');

        $tip = $this->publishWebChange();

        $this->docker()->cutAt($call);

        $cut = $this->update();
        $next = $this->update();

        $this->assertNotSame(0, $cut->exitCode);
        $this->assertTrue($next->hasSucceeded(), $next->errorOutput);
        $this->assertWholeRelease($tip);
    }

    public function test_an_update_cut_off_after_its_commit_was_written_keeps_the_new_release(): void
    {
        $this->installation();

        $tip = $this->publishWebChange();

        $this->assertTrue($this->update()->hasSucceeded());

        $work = $this->folder().'/.update/work';

        mkdir($work.'/previous/services/web', 0777, true);

        file_put_contents($work.'/previous/services/web/old.txt', "old\n");
        file_put_contents($work.'/target', $tip."\n");

        mkdir($this->folder().'/.update/lock', 0777, true);

        file_put_contents($this->folder().'/.update/lock/pid', (string) $this->deadProcessId());
        file_put_contents($this->folder().'/.update/lock/phase', "start {$tip}");

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertWholeRelease($tip);
    }

    /**
     * Asserts that the installation is wholly the release of the commit: its mark, its files and no work left over.
     */
    private function assertWholeRelease(string $commit): void
    {
        $this->assertSame($commit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/new.txt');
        $this->assertFileDoesNotExist($this->folder().'/services/web/old.txt');
        $this->assertDirectoryDoesNotExist($this->folder().'/.update/work');
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function finishingCuts(): array
    {
        return [
            'while the services start' => [self::COMPOSE_UP, false],
            'while the journal opens for work' => [self::MAINTENANCE_OFF, false],
            'while the agent images are made' => [self::AGENT_IMAGE_BUILD, false],
            'before the old workers are replaced' => ['compose config --services', true],
            'while the old app is stopped' => ['stop '.self::OLD_APP, true],
            'while the other services are made anew' => ['compose up -d --no-deps scheduler', true],
            'while the agent images of a rolled release are made' => [self::AGENT_IMAGE_BUILD, true],
        ];
    }

    #[DataProvider('finishingCuts')]
    public function test_one_round_of_the_updater_finishes_a_release_cut_off_after_its_commit(string $call, bool $isRolled): void
    {
        $this->installation(...($isRolled ? ['rolling-release'] : []));

        if ($isRolled) {
            $this->docker()->respondOnceFrom($this->recording('updated'), 'compose ps -q app');
        }

        $tip = $this->publishWebChange();

        $this->docker()->cutAt($call);

        $this->assertFalse($this->update()->hasSucceeded());
        $this->assertSame($tip, $this->commitFile());

        $run = $this->roundAfterACut();

        $status = File::get($this->folder().'/storage/installation/reports/status');

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertWholeRelease($tip);
        $this->assertStringContainsString("running=no\nresult=updated\n", $status);
        $this->assertNotContains(self::IMAGE_RESTORE, $this->docker()->calls());
    }

    public function test_one_round_of_the_updater_puts_back_a_release_cut_off_before_its_commit(): void
    {
        $this->installation();

        $this->publishWebChange();

        $this->docker()->cutAt(self::COMPOSE_BUILD);

        $this->assertFalse($this->update()->hasSucceeded());

        $run = $this->roundAfterACut();

        $reports = $this->folder().'/storage/installation/reports';

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');
        $this->assertDirectoryDoesNotExist($this->folder().'/.update/work');
        $this->assertStringContainsString("running=no\nresult=failed\n", File::get("{$reports}/status"));
        $this->assertStringContainsString($this->terminalText('update.interrupted'), File::get("{$reports}/last.log"));
    }

    /**
     * Runs one round of the updater as it starts again after a cut that left the status saying an update runs.
     */
    private function roundAfterACut(): ShellRun
    {
        $reports = $this->folder().'/storage/installation/reports';

        File::ensureDirectoryExists($reports);

        File::put("{$reports}/status", "running=no\nresult=running\nstep=build\n");

        $this->docker()->respond(['info']);

        return $this->docker()->run($this->folder().'/scripts/updater.sh', ['UPDATER_ROUND' => 'once']);
    }

    public function test_an_update_downloads_the_images_its_release_names_and_builds_none(): void
    {
        $run = $this->updateToNamedImages(pullExit: 0);
        $calls = $this->docker()->calls();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertCount(2, preg_grep('~^pull ghcr\.io/jessegall/agent-journal-(app|web)@sha256:~', $calls));
        $this->assertCount(2, preg_grep('~^tag ghcr\.io/\S+ journal-fake-(app|web)$~', $calls));
        $this->assertCount(1, array_keys($calls, self::COMPOSE_BUILD, true), 'Only the install built.');
    }

    public function test_an_update_builds_the_images_when_one_cannot_be_downloaded(): void
    {
        $run = $this->updateToNamedImages(pullExit: 1);
        $calls = $this->docker()->calls();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertCount(2, array_keys($calls, self::COMPOSE_BUILD, true), 'The install and the update built.');
        $this->assertSame([], preg_grep('~^tag ghcr\.io/~', $calls));
        $this->assertStringContainsString($this->terminalText('images.building_instead'), $run->errorOutput);
    }

    /**
     * Installs, then updates to a release that names its images, whose downloads end with the given exit code.
     */
    private function updateToNamedImages(int $pullExit): ShellRun
    {
        $this->installation();

        $this->docker()->respond(['info', '--format', '{{.Architecture}}'], "x86_64\n");
        $this->docker()->respond(['pull', '@ANY@'], exit: $pullExit);
        $this->docker()->respond(['tag', '@ANY@', '@ANY@']);

        $compose = dirname(__DIR__).'/Fixtures/Install/compose.yaml';

        $this->nameReleaseImages($this->repository(), $this->docker()->home, $compose);

        $this->publishWebChange();

        return $this->update();
    }

    /**
     * Installs the fixture release with install.sh; the given recordings change the answers of the update after it.
     */
    private function installation(string ...$changes): void
    {
        $recordings = array_map($this->recording(?), $changes);

        $this->docker = RecordedDocker::fromFiles([
            ...$recordings,
            $this->recording('installed'),
            $this->recording('updated'),
        ]);

        $this->repository = new ReleaseRepository($this->docker->home);

        $this->repository
            ->addProjectFiles([
                '.env.example',
                'compose.domain.yaml',
                'scripts/lib',
                'installer',
                'resources/terminal/lib/texts.sh',
                'resources/terminal/texts.tsv',
                'update.sh',
                'scripts/updater.sh',
            ])
            ->addFixture('compose.yaml', 'compose.yaml')
            ->addFixture('services', 'services')
            ->write('services/web/old.txt', "old\n")
            ->write('.docker/web/Dockerfile', "FROM caddy:2.11\n")
            ->write('.docker/web/Caddyfile', ":54700\n")
            ->write('.docker/web/artifact-view.html', "before\n");

        $this->installedCommit = $this->repository->publish();

        $run = $this->docker->run(dirname(__DIR__, 2).'/install.sh', $this->sourceOf() + [
            'JOURNAL_FOLDER' => $this->folder(),
            'APP_PORT' => (string) $this->freePort(),
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());

        $this->publishesPlayPort();
    }

    /**
     * Has the front door publish the port of Play that .env names, as one made from those settings does.
     */
    private function publishesPlayPort(): void
    {
        preg_match('/^JOURNAL_PLAY_PORT=(\d+)$/m', File::get($this->folder().'/.env'), $found);

        $this->docker()->respond(['compose', 'port', 'web', '54710'], "127.0.0.1:{$found[1]}\n");
    }

    /**
     * Updates the installation to a new release and gives the calls to Docker it took.
     *
     * @return list<string>
     */
    private function callsOfUpdate(): array
    {
        $this->publishWebChange();

        $before = count($this->docker()->calls());
        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        return array_slice($this->docker()->calls(), $before);
    }

    /**
     * Updates an installation that can roll to what was published and gives all calls to Docker.
     *
     * @return list<string>
     */
    private function callsOfRollingUpdate(): array
    {
        $this->docker()->respondOnceFrom($this->recording('updated'), 'compose ps -q app');

        $this->repository()->publish();

        $run = $this->update();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        return $this->docker()->calls();
    }

    /**
     * The project's own update script.
     */
    private function projectScript(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2).'/update.sh');
    }

    /**
     * Gives the agent daemon a new definition, which only an update that holds requests can apply.
     */
    private function changeTheAgentDaemon(): void
    {
        // The look before a rolling update finds one app.
        $this->docker()->respondOnceFrom($this->recording('updated'), 'compose ps -q app');

        $this->changeDefinition('agent-docker');
    }

    /**
     * Has Compose define the service differently in the next release than in the installed one.
     */
    private function changeDefinition(string $service): void
    {
        $look = "compose --project-directory . -f @ANY@ config --hash {$service}";

        $this->docker()->respondOnceFrom($this->recording('definition-before'), $look);
        $this->docker()->respond(explode(' ', $look), "{$service} after\n");
    }

    /**
     * Publishes a new tip that changes only the web image's inputs.
     */
    private function publishWebChange(): string
    {
        $this->repository()->remove('services/web/old.txt')->write('services/web/new.txt', "new\n");

        return $this->repository()->publish();
    }

    public function test_updating_a_served_domain_keeps_the_agent_address_and_data_when_enabling_ipv6(): void
    {
        $this->installation();

        $folder = $this->folder();
        $settingsFile = "{$folder}/.env";
        $settings = "\nJOURNAL_DOMAIN=journal.example.com\nCOMPOSE_FILE=compose.yaml:compose.domain.yaml\n";

        File::append($settingsFile, $settings);

        File::put("{$folder}/storage/kept.txt", 'data');

        $before = File::get($settingsFile);

        preg_match_all('/^JOURNAL_DOCKER_(?:JOURNAL_ADDRESS|SUBNET)=.+$/m', $before, $agentNetwork);

        $docker = $this->docker();

        $docker->respond(['network', 'create', '--label', '@ANY@', '--ipv6', '@ANY@'], "ipv6-check\n");
        $docker->respond(['network', 'rm', 'ipv6-check'], "ipv6-check\n");

        $this->publishWebChange();

        $run = $this->update();
        $after = File::get($settingsFile);
        $compose = Yaml::parseFile("{$folder}/compose.domain.yaml");

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString("JOURNAL_WEB_IPV6=true\n", $after);
        $this->assertCount(2, $agentNetwork[0]);

        foreach ($agentNetwork[0] as $setting) {
            $this->assertStringContainsString($setting."\n", $after);
        }

        $this->assertSame('data', File::get("{$folder}/storage/kept.txt"));
        $this->assertContains('network rm ipv6-check', $docker->calls());
        $this->assertSame('${JOURNAL_WEB_IPV6:-false}', $compose['networks']['front-door']['enable_ipv6']);
        $this->assertSame(2, $compose['services']['web']['networks']['front-door']['gw_priority']);
    }

    public function test_an_update_by_hand_without_asking_ends_well_with_an_app_that_never_answers(): void
    {
        $this->installation();
        $this->silenceTheApp();

        $this->repository()->write('database/migrations/2026_12_11_000000_create_widgets_table.php', "<?php\n");
        $this->repository()->publish();

        $script = $this->docker()->home.'/by-hand.sh';

        file_put_contents($script, 'exec sh '.$this->folder()."/update.sh --without-asking\n");

        $run = $this->docker()->run($script, ['JOURNAL_APP_ANSWER_SECONDS' => '0.1'] + $this->sourceOf());

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString(__('core.terminal_texts.update.without_asking_now'), $run->output);
    }

    public function test_an_update_that_cannot_ask_for_running_work_ends_and_names_the_way_around(): void
    {
        $this->installation();
        $this->silenceTheApp();

        $this->repository()->write('database/migrations/2026_12_11_000000_create_widgets_table.php', "<?php\n");
        $this->repository()->publish();

        $run = $this->update(['JOURNAL_APP_ANSWER_SECONDS' => '0.1']);

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('./update.sh --without-asking', $run->errorOutput);
    }

    /**
     * Puts a docker before the recorded one whose commands in the app never end.
     */
    private function silenceTheApp(): void
    {
        $home = $this->docker()->home;

        File::ensureDirectoryExists("{$home}/recorded");
        File::copy("{$home}/bin/docker", "{$home}/recorded/docker");
        File::chmod("{$home}/recorded/docker", 0755);

        $this->docker()->addExecutable('docker', <<<'SH'
            #!/bin/sh
            case "$*" in
                'compose exec -T app '* | 'exec '*' php artisan journal:hand-over') exec sleep 100 ;;
            esac
            exec "$HOME/recorded/docker" "$@"

            SH);
    }

    /**
     * Runs update.sh in the installation.
     *
     * @param  array<string, string>  $environment
     * @return ShellRun
     */
    private function update(array $environment = []): ShellRun
    {
        $once = ['JOURNAL_ANSWER_RETRY_SECONDS' => '0'];

        return $this->docker()->run($this->folder().'/update.sh', $environment + $once + $this->sourceOf());
    }

    /**
     * The environment that names the repository the installation updates from.
     *
     * @return array<string, string>
     */
    private function sourceOf(): array
    {
        return [
            'JOURNAL_REPOSITORY' => $this->repository()->address(),
            'JOURNAL_BRANCH' => 'version-6',
        ];
    }

    /**
     * @return RecordedDocker
     */
    private function docker(): RecordedDocker
    {
        return $this->docker ?? throw new \LogicException('The installation is not made.');
    }

    /**
     * @return ReleaseRepository
     */
    private function repository(): ReleaseRepository
    {
        return $this->repository ?? throw new \LogicException('The installation is not made.');
    }

    /**
     * The folder the journal is installed in.
     */
    private function folder(): string
    {
        return $this->docker()->home.'/journal';
    }

    /**
     * The commit .installed-commit holds.
     */
    private function commitFile(): string
    {
        return trim((string) file_get_contents($this->folder().'/.installed-commit'));
    }

    /**
     * The path of a recording of the real docker's answers.
     */
    private function recording(string $name): string
    {
        return dirname(__DIR__)."/Recordings/Docker/$name.json";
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
     * The id of a process that has ended.
     */
    private function deadProcessId(): int
    {
        $process = new Process(['sh', '-c', 'echo $$']);

        return (int) $process->mustRun()->getOutput();
    }

    /**
     * Whether the installed file of the release is one only its owner can read.
     */
    private function isUnreadableByOthers(string $path): bool
    {
        return (fileperms($this->folder().'/'.$path) & self::READABLE_BY_OTHERS) !== self::READABLE_BY_OTHERS;
    }
}
