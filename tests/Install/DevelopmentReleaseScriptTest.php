<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsRunningWorkers;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * Covers traffic, migration and turn handover in a development release.
 */
#[TestSubject('scripts/lib/development-release.sh')]
final class DevelopmentReleaseScriptTest extends EngineTestCase
{
    use CountsRunningWorkers;

    private const string OLD_APP = '1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d7e8f9a0b1c2d3e4f5a6b7c8d9e0f1a2b';

    private const string CANDIDATE = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    private const string OLD_COMMIT = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const string NEW_COMMIT = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    private RecordedDocker $docker;

    private string $releases;

    private string $updates;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::fromFiles([
            $this->recording('development-roll'),
            $this->recording('rolling-release'),
            $this->recording('updated'),
        ]);

        $this->docker->addExecutable('git', "#!/bin/sh\nexit 0\n");

        $this->docker->respondOnceFrom($this->recording('updated'), 'compose ps -q app');

        $home = $this->docker->home;

        $this->releases = "{$home}/releases";
        $this->updates = "{$home}/updates";

        $old = "{$this->releases}/".self::OLD_COMMIT;
        $target = "{$this->releases}/".self::NEW_COMMIT;

        File::ensureDirectoryExists($old);
        File::ensureDirectoryExists("{$target}/.docker/web");
        File::ensureDirectoryExists("{$this->updates}/development-work");

        File::copyDirectory(base_path('scripts'), "{$target}/scripts");
        File::copyDirectory(base_path('resources/terminal'), "{$target}/resources/terminal");

        File::put("{$home}/.env", "JOURNAL_SOURCE_FOLDER={$old}\nJOURNAL_RELEASES_FOLDER={$this->releases}\n");
        File::put("{$target}/.docker/web/Caddyfile", "candidate configuration\n");
        File::put("{$this->updates}/development-work/prepared", '');
        File::put("{$this->updates}/development-release", self::OLD_COMMIT.' '.self::NEW_COMMIT."\n");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker->stop();

        parent::tearDown();
    }

    #[TestWith([false], 'compatible database changes')]
    #[TestWith([true], 'incompatible database changes')]
    public function test_a_development_release_switches_only_after_migration_and_leaves_existing_turns_running(
        bool $held,
    ): void {
        $check = 'exec '.self::CANDIDATE.' php artisan journal:migrations-can-roll';

        if ($held) {
            $failure = $this->recording('pending-migration');
            $call = 'compose run --rm --no-deps -T app php artisan migrate:status --pending=1';

            $this->docker->respondOnceAs($failure, $call, $check);

            $status = 'exec '.self::CANDIDATE.' php artisan migrate:status --pending=1';

            $this->docker->respondOnceAs($failure, $call, $status);
        }

        $run = $this->runRelease();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);

        $calls = $this->docker->calls();
        $migrated = array_search('exec '.self::CANDIDATE.' php artisan migrate --force', $calls, true);

        $route = array_search(
            'compose exec -T -e JOURNAL_APP_HOST=journal-fake-app-2 web caddy reload'
            .' --address unix//run/journal-caddy.sock --config - --adapter caddyfile',
            $calls,
            true,
        );

        $stopped = array_search('stop '.self::OLD_APP, $calls, true);

        $this->assertIsInt($migrated);
        $this->assertIsInt($route);
        $this->assertIsInt($stopped);
        $this->assertGreaterThan($migrated, $route);
        $this->assertNotContains('compose stop turns', $calls);
        $this->assertNotEmpty(preg_grep('/ up -d --no-deps --no-recreate --no-build agent-docker$/', $calls));
        $this->assertFileDoesNotExist("{$this->updates}/development-release");

        $down = 'exec '.self::CANDIDATE.' php artisan down';
        $up = 'exec '.self::CANDIDATE.' php artisan up';

        if ($held) {
            $this->assertGreaterThan(array_search($down, $calls, true), $migrated);
            $this->assertGreaterThan($stopped, array_search($up, $calls, true));

            return;
        }

        $this->assertNotContains($down, $calls);
        $this->assertNotContains($up, $calls);
    }

    public function test_a_worker_of_the_new_release_runs_before_the_old_one_stops(): void
    {
        $run = $this->runRelease();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);

        $calls = $this->docker->calls();

        foreach (['background', 'queue', 'signins', 'checks', 'copies', 'images', 'long'] as $service) {
            $old = "journal-fake-{$service}-1";

            $this->assertContains("stop {$old}", $calls);
            $this->assertSame(1, $this->fewestRunning($calls, $service, $old), $service);
        }

        $this->assertEmpty(preg_grep('/--scale (scheduler|signal-listener)=/', $calls));
    }

    public function test_the_old_turns_are_told_to_take_nothing_new_and_are_left_running(): void
    {
        $run = $this->runRelease();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);

        $calls = $this->docker->calls();
        $started = array_search('update --restart=no journal-fake-turns-1', $calls, true);
        $new = preg_grep('/--scale turns=2 turns$/', $calls);

        $this->assertIsInt($started);
        $this->assertNotEmpty($new);
        $this->assertLessThan($started, array_key_first($new));
        $this->assertContains('kill -s USR1 journal-fake-turns-1', $calls);
        $this->assertNotContains('stop journal-fake-turns-1', $calls);
        $this->assertNotContains('rm --volumes journal-fake-turns-1', $calls);
        $this->assertSame("journal-fake-turns-1\n", File::get("{$this->updates}/retired-turns"));
    }

    public function test_the_new_app_reports_the_update_only_once_the_database_is_migrated(): void
    {
        $run = $this->runRelease();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);

        $calls = $this->docker->calls();
        $report = 'exec '.self::CANDIDATE.' php artisan journal:update-reported';
        $migrated = array_search('exec '.self::CANDIDATE.' php artisan migrate --force', $calls, true);

        $this->assertGreaterThan($migrated, array_search($report, $calls, true));
    }

    public function test_migrations_that_met_a_change_of_the_running_journal_run_again(): void
    {
        $migrate = 'exec '.self::CANDIDATE.' php artisan migrate --force';
        $recorded = 'compose run --rm --no-deps -T app php artisan migrate --force';

        $this->docker->respondOnceAs($this->recording('met-migration'), $recorded, $migrate);

        $run = $this->runRelease();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);
        $this->assertCount(2, array_keys($this->docker->calls(), $migrate, true));
    }

    public function test_a_candidate_that_fails_readiness_leaves_the_old_app_and_checkout_serving(): void
    {
        $target = "{$this->releases}/".self::NEW_COMMIT;

        $attempt = "compose --project-directory . -f {$target}/compose.yaml -f {$target}/compose.override.yaml"
            .' up -d --no-deps --no-recreate --scale app=2 app';

        $recorded = 'compose up -d --no-deps --no-recreate --scale app=2 app';

        $this->docker->respondOnceAs($this->recording('app-crashed'), $recorded, $attempt);

        $run = $this->runRelease();

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('installed='.self::OLD_COMMIT, File::get("{$this->updates}/status"));

        $settings = File::get("{$this->docker->home}/.env");
        $old = "{$this->releases}/".self::OLD_COMMIT;

        $this->assertStringContainsString("JOURNAL_SOURCE_FOLDER={$old}\n", $settings);

        $calls = $this->docker->calls();

        $this->assertContains('rm --volumes '.self::CANDIDATE, $calls);
        $this->assertNotContains('stop '.self::OLD_APP, $calls);
        $this->assertNotContains('exec '.self::CANDIDATE.' php artisan migrate --force', $calls);
    }

    public function test_the_running_front_door_gets_the_files_its_new_settings_import(): void
    {
        $folder = "{$this->docker->home}/door";

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/Caddyfile", "import Viewer\n:80 {\n\timport from_the_viewer\n}\n");
        File::put("{$folder}/Viewer", "(from_the_viewer) {\n\trespond ok\n}\n");

        $run = $this->docker->run(base_path('tests/Fixtures/Development/print-door-settings.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
            'DOOR_FOLDER' => $folder,
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $this->assertSame(
            "(from_the_viewer) {\n\trespond ok\n}\n:80 {\n\timport from_the_viewer\n}\n",
            $run->output,
        );
    }

    public function test_a_step_that_waits_says_what_it_waits_for(): void
    {
        $run = $this->docker->run(base_path('tests/Fixtures/Development/wait-telling.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
            'UPDATER_BEAT_SECONDS' => '0.1',
            'UPDATER_TELL_SECONDS' => '0',
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);
        $this->assertStringContainsString('update.still_waiting', File::get("{$this->docker->home}/last.log"));
    }

    #[TestWith(["FROM caddy:2.12\n", true], 'another base image')]
    #[TestWith(["FROM caddy:2.11\nCOPY new /new\n", false], 'other files on the same base image')]
    #[TestWith(["FROM caddy:2.11\nLABEL journal.definition=2\n", true], 'a definition the pages need')]
    public function test_the_running_front_door_goes_on_until_its_base_image_or_its_label_changes(
        string $dockerfile,
        bool $isRenewed,
    ): void {
        $this->giveFrontDoor(self::OLD_COMMIT, "FROM caddy:2.11\n");
        $this->giveFrontDoor(self::NEW_COMMIT, $dockerfile);

        $compose = ['compose', '--project-directory', '.', '-f', '@ANY@', '-f', '@ANY@'];

        $this->docker->respond([...$compose, 'build', 'web']);
        $this->docker->respond([...$compose, 'up', '-d', '--no-deps', '--no-build', 'web']);

        $run = $this->docker->run(base_path('tests/Fixtures/Development/renew-services.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
            'NEW_COMMIT' => self::NEW_COMMIT,
            'OLD_COMMIT' => self::OLD_COMMIT,
        ]);

        $starts = array_filter(
            $this->docker->calls(),
            static fn (string $call): bool => str_ends_with($call, '--no-build web'),
        );

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);
        $this->assertCount($isRenewed ? 1 : 0, $starts);
    }

    /**
     * @param  list<string>  $networks
     */
    #[TestWith([['default'], true], 'a front door without a network of the release')]
    #[TestWith([['default', 'tunnel-egress'], false], 'a front door without a page of the release')]
    #[TestWith([['default', 'tunnel-egress'], true], 'a complete front door')]
    public function test_a_development_release_ends_by_giving_the_front_door_what_it_lacks(
        array $networks,
        bool $hasPages,
    ): void {
        $target = "{$this->releases}/".self::NEW_COMMIT;
        $compose = [
            'compose', '--project-directory', '.', '-f', "{$target}/compose.yaml",
            '-f', "{$target}/compose.override.yaml",
        ];

        File::put("{$target}/.docker/web/Dockerfile", "FROM caddy:2.11\nCOPY page.html /srv/artifact-view/\n");
        $this->docker->respond([...$compose, 'ps', '-q'], "id-web\n");
        $this->docker->respond(['inspect', 'id-web'], $this->inspectedDoor($networks));
        $this->docker->respond([...$compose, 'config', '--format', 'json'], $this->describedDoor());
        $this->docker->respond(
            ['compose', 'exec', '-T', 'web', 'test', '-f', '/srv/artifact-view/page.html'],
            exit: $hasPages ? 0 : 1,
        );
        $this->docker->respond(['network', 'connect', '--alias', 'web', 'journal_tunnel-egress', 'journal-web-1']);
        $this->docker->respond(
            [...$compose, 'up', '-d', '--no-deps', '--force-recreate', '--timeout', '2', '--wait', '--wait-timeout', '600', 'web'],
        );

        $run = $this->runRelease();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);

        $calls = $this->docker->calls();
        $isConnected = in_array('tunnel-egress', $networks, true);

        $this->assertCount($isConnected ? 0 : 1, preg_grep('/^network connect /', $calls));
        $this->assertCount($hasPages ? 0 : 1, preg_grep('/ up .*--force-recreate .*web$/', $calls));
    }

    public function test_an_update_from_a_release_that_lacks_a_function_of_the_new_one_runs_the_new_ones(): void
    {
        $run = $this->runRelease(['OLDER_SCRIPTS' => 'yes']);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);
        $this->assertNewServicesFindWhatTheyRead();
        $this->assertStringContainsString('result=updated', File::get("{$this->updates}/status"));
    }

    public function test_an_update_an_older_script_staged_goes_on_and_makes_what_the_new_services_read(): void
    {
        File::put("{$this->updates}/development-work/commit", self::NEW_COMMIT."\n");
        File::put("{$this->updates}/development-work/candidate", self::CANDIDATE."\n");

        $run = $this->runRelease(['OLDER_SCRIPTS' => 'yes']);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);
        $this->assertNewServicesFindWhatTheyRead();
        $this->assertNotContains('exec '.self::CANDIDATE.' php artisan migrate --force', $this->docker->calls());
    }

    public function test_a_step_that_keeps_failing_after_the_switch_ends_the_update_with_one_set_of_workers(): void
    {
        $target = "{$this->releases}/".self::NEW_COMMIT;
        $call = "compose --project-directory . -f {$target}/compose.yaml -f {$target}/compose.override.yaml"
            .' up -d --no-deps scheduler signal-listener updater';

        $this->failEachRun($call);

        $this->assertFalse($this->runRelease()->hasSucceeded());
        $this->assertFalse($this->runRelease()->hasSucceeded());
        $this->assertFileExists("{$this->updates}/development-release");

        $this->assertFalse($this->runRelease()->hasSucceeded());

        $status = File::get("{$this->updates}/status");
        $workersStarted = preg_grep('/--scale queue=2 queue$/', $this->docker->calls());

        $this->assertStringContainsString('result=failed', $status);
        $this->assertStringContainsString('installed='.self::NEW_COMMIT, $status);
        $this->assertStringContainsString("\nreason=", $status);
        $this->assertFileDoesNotExist("{$this->updates}/development-release");
        $this->assertCount(1, $workersStarted);
    }

    public function test_a_step_that_keeps_failing_before_the_switch_goes_back_to_the_old_version(): void
    {
        $target = "{$this->releases}/".self::NEW_COMMIT;
        $call = "compose --project-directory . -f {$target}/compose.yaml -f {$target}/compose.override.yaml"
            .' up -d --no-deps --no-recreate --scale queue=2 queue';

        $this->docker->respond(['inspect', '--format', '{{.State.Status}}', self::OLD_APP], "running\n");
        $this->failEachRun($call);

        $this->assertFalse($this->runRelease()->hasSucceeded());
        $this->assertFalse($this->runRelease()->hasSucceeded());
        $this->assertFalse($this->runRelease()->hasSucceeded());

        $status = File::get("{$this->updates}/status");

        $this->assertStringContainsString('result=failed', $status);
        $this->assertStringContainsString('installed='.self::OLD_COMMIT, $status);
        $this->assertFileDoesNotExist("{$this->updates}/development-release");
        $this->assertNotContains('stop '.self::OLD_APP, $this->docker->calls());
        $this->assertNotContains('stop journal-fake-queue-1', $this->docker->calls());
    }

    public function test_a_new_service_with_an_image_of_its_own_waits_for_the_step_that_builds_it(): void
    {
        $run = $this->docker->run(base_path('tests/Fixtures/Development/start-added-services.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame("up -d --no-deps --no-recreate --no-build queue notices\n", $run->output);
    }

    public function test_everyone_may_read_the_checkout_images_are_built_from_and_only_its_owner_the_settings(): void
    {
        $run = $this->docker->run(base_path('tests/Fixtures/Development/prepare-checkout.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame("-rw-r--r--\n-rw-------\n0077\n", $run->output);
    }

    /**
     * Fails the call in each of the three runs an update gets.
     */
    private function failEachRun(string $call): void
    {
        $failure = $this->recording('app-crashed');
        $recorded = 'compose up -d --no-deps --no-recreate --scale app=2 app';

        foreach (range(1, 3) as $run) {
            $this->docker->respondOnceAs($failure, $recorded, $call);
        }
    }

    /**
     * Asserts the passwords the release's services mount are there and its demos are switched on.
     */
    private function assertNewServicesFindWhatTheyRead(): void
    {
        $installation = "{$this->docker->home}/storage/installation";

        $this->assertFileExists("{$installation}/artifact-viewer-password");
        $this->assertFileExists("{$installation}/guest-chat-password");
        $this->assertStringContainsString('demos', File::get("{$this->docker->home}/.env"));
    }

    /**
     * The running front door as docker inspect gives it, on the networks named.
     *
     * @param  list<string>  $networks
     */
    private function inspectedDoor(array $networks): string
    {
        $joined = [];

        foreach ($networks as $network) {
            $joined["journal_{$network}"] = ['Aliases' => ['web']];
        }

        return json_encode([[
            'Name' => '/journal-web-1',
            'State' => ['Running' => true],
            'Config' => ['Labels' => ['com.docker.compose.service' => 'web']],
            'NetworkSettings' => ['Networks' => $joined],
            'Mounts' => [],
        ]], JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * What Compose describes for the release: a front door on two networks.
     */
    private function describedDoor(): string
    {
        return json_encode([
            'networks' => [
                'default' => ['name' => 'journal_default'],
                'tunnel-egress' => ['name' => 'journal_tunnel-egress'],
            ],
            'services' => ['web' => ['networks' => ['default' => null, 'tunnel-egress' => null]]],
        ], JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * Gives the checkout of the commit a front door that is built from the text.
     */
    private function giveFrontDoor(string $commit, string $dockerfile): void
    {
        $checkout = "{$this->releases}/{$commit}";

        File::ensureDirectoryExists("{$checkout}/.docker/web");

        File::put("{$checkout}/compose.yaml", "services: {}\n");
        File::put("{$checkout}/.docker/web/Dockerfile", $dockerfile);
    }

    /**
     * Runs the host handover using the test project's recorded Docker replies.
     *
     * @param  array<string, string>  $environment
     * @return ShellRun
     */
    private function runRelease(array $environment = []): ShellRun
    {
        return $this->docker->run(base_path('tests/Fixtures/Development/release-round.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
            'UPDATER_BEAT_SECONDS' => '0.1',
            ...$environment,
        ]);
    }

    /**
     * Gives the recording that supplies one case of the Docker responses.
     */
    private function recording(string $name): string
    {
        return base_path("tests/Recordings/Docker/{$name}.json");
    }
}
