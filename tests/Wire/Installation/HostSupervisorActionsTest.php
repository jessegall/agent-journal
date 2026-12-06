<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use SplFileObject;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockHostSupervisor;
use Tests\Support\Installation\MockInstallation;
use Tests\TestCase;

#[OverTheWire]
final class HostSupervisorActionsTest extends TestCase
{
    private const string APP = '1111111111111111111111111111111111111111111111111111111111111111';

    private const string CREDENTIALS = '2222222222222222222222222222222222222222222222222222222222222222';

    private const string REFUSED = '3333333333333333333333333333333333333333333333333333333333333333';

    private const string DISPOSABLE = '4444444444444444444444444444444444444444444444444444444444444444';

    private MockInstallation $installation;

    private MockHostSupervisor $host;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installation = MockInstallation::contained();
        $this->host = $this->installation->supervisor();
    }

    protected function tearDown(): void
    {
        $this->host->remove();
        $this->installation->remove();

        parent::tearDown();
    }

    public function test_it_starts_the_enrolled_app_by_id_and_leaves_credentials_stopped(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec', 'credentials' => 'credentials-spec']);
        $this->container('app', self::APP, 'app-spec', 'exited');
        $this->container('credentials', self::CREDENTIALS, 'credentials-spec', 'exited');
        $this->runPass();

        $this->assertSame('reconciled', $this->host->reading('status'));
        $this->assertTrue($this->installation->docker->wasRequested('start', self::APP));
        $this->assertFalse($this->installation->docker->wasRequested('start', self::CREDENTIALS));
        $this->assertSame(['credential-service', 'exited'], explode("\n", $this->host->reading('fault-credentials')));
    }

    public function test_it_blocks_an_altered_specification_before_mutating_the_engine(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'altered-spec', 'exited');
        $this->runPass();

        $this->assertSame('spec-mismatch', $this->host->reading('status'));
        $this->assertSame('denied', $this->host->reading('session-admission'));
        $this->assertFalse($this->installation->docker->wasRequested('start', self::APP));
    }

    public function test_it_collects_only_stopped_candidates_whose_identity_matches_the_receipt(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $this->container('candidate', self::DISPOSABLE, 'discardable-spec', 'exited');
        $this->container('unowned', self::REFUSED, 'foreign-spec', 'exited');
        $this->host->candidate(self::DISPOSABLE, 'discardable-spec');
        $this->host->candidate(self::REFUSED, 'discardable-spec');
        $this->host->candidate(self::APP, 'app-spec');
        $this->runPass();

        $this->assertTrue($this->installation->docker->wasRequested(' rm ', self::DISPOSABLE));
        $this->assertFalse($this->installation->docker->wasRequested(' rm ', self::REFUSED));
        $this->assertFalse($this->installation->docker->wasRequested(' rm ', self::APP));
    }

    public function test_an_unchanged_release_and_an_offline_branch_leave_the_app_running(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $commit = str_repeat('a', 40);
        $this->host->enrollRelease($commit, $commit);
        $this->runPass();

        $this->assertSame('reconciled', $this->host->reading('status'));
        $this->assertStringNotContainsString('fetch', $this->host->gitCalls());
        $this->assertFalse($this->installation->docker->wasRequested('build', '--file'));

        $this->host->setMockFile('release-offline');
        $this->runPass();

        $this->assertSame('release-deferred', $this->host->reading('status'));
        $this->assertSame($commit, $this->host->reading('installed-commit'));
    }

    public function test_a_branch_that_moves_during_fetch_is_never_staged(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $installed = str_repeat('a', 40);
        $this->host->enrollRelease($installed, str_repeat('b', 40));
        $this->host->setMockFile('release-next-tip', str_repeat('c', 40));
        $this->runPass();

        $this->assertSame('release-deferred', $this->host->reading('status'));
        $this->assertStringNotContainsString('ls-tree', $this->host->gitCalls());
        $this->assertSame($installed, $this->host->reading('installed-commit'));
    }

    public function test_a_release_tree_cannot_stage_a_symlink(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $installed = str_repeat('a', 40);
        $candidate = str_repeat('b', 40);
        $this->host->enrollRelease($installed, $candidate);
        $this->host->setMockFile('release-tree', "120000 blob {$candidate}\tapp/Version.php\n");
        $this->runPass();

        $this->assertSame('release-deferred', $this->host->reading('status'));
        $this->assertStringNotContainsString('cat-file', $this->host->gitCalls());
        $this->assertFalse($this->installation->docker->wasRequested('build', '--file'));
    }

    public function test_changed_php_builds_the_app_while_unchanged_images_are_reused(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $installed = str_repeat('a', 40);
        $candidate = str_repeat('b', 40);
        $asset = str_repeat('c', 40);
        $this->host->enrollRelease($installed, $candidate);
        $this->host->enrollBuilds(['app/Version.php' => $installed, 'resources/js/app.ts' => $asset]);
        $this->host->setMockFile('release-tree', implode("\n", [
            "100644 blob {$candidate}\tapp/Version.php",
            "100644 blob {$asset}\tresources/js/app.ts",
        ])."\n");
        $this->host->setMockFile('git-blob-'.$candidate, "<?php\n");
        $this->host->setMockFile('git-blob-'.$asset, "export {}\n");
        $this->runPass();

        $builds = $this->installation->docker->callsHolding('build --quiet');
        $this->assertCount(1, $builds);
        $this->assertStringContainsString('context-app', $builds[0]);
        $this->assertFalse($this->installation->docker->wasRequested('stop', self::APP));
    }

    public function test_it_bounds_health_recovery_by_container_identity(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'unhealthy');
        $this->host->setMockFile('container-'.self::APP.'-unhealthy');
        $this->runPass();

        $this->assertSame(['ordinary-service', 'unresolved'], explode("\n", $this->host->reading('fault-app')));
        $this->assertSame('1', $this->host->reading('restart-app'));
        $this->assertTrue($this->installation->docker->wasRequested('restart', self::APP));
    }

    public function test_it_records_one_migration_before_admitting_the_candidate_app(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $installed = str_repeat('a', 40);
        $candidate = str_repeat('b', 40);
        $this->host->enrollRelease($installed, $candidate);
        $this->host->enrollBuilds(['app/Version.php' => $installed]);
        $this->host->enrollReleaseGate();
        $this->host->setMockFile('release-tree', "100644 blob {$candidate}\tapp/Version.php\n");
        $this->host->setMockFile('release-diff', "A\tdatabase/migrations/next.php\n");
        $this->host->setMockFile('git-blob-'.$candidate, "<?php\n");
        $this->host->setMockFile('service-app-new-id', self::DISPOSABLE);
        $this->host->setMockFile('container-'.self::DISPOSABLE.'-spec', 'candidate-spec');
        $this->host->setMockFile('container-'.self::DISPOSABLE.'-status', 'healthy');
        $this->host->setMockFile('container-'.self::DISPOSABLE.'-image', 'sha256:'.str_repeat('0', 64));

        $this->runPass();
        $this->runPass();

        $calls = $this->installation->docker->calls();
        $migration = array_find_key($calls, fn (string $call) => str_contains($call, 'php artisan migrate --force'));
        $started = array_find_key($calls, fn (string $call) => str_contains($call, 'up -d --no-deps --wait app'));
        $this->assertNotNull($migration);
        $this->assertNotNull($started);
        $this->assertGreaterThan($migration, $started);
        $this->assertCount(1, $this->installation->docker->callsHolding('php artisan migrate --force'));
        $this->assertSame($candidate, $this->host->reading('database-baseline'));
        $this->assertSame($candidate, $this->host->reading('installed-commit'));
    }

    public function test_failed_promotion_restores_the_database_and_leaves_the_old_release_active(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $installed = str_repeat('a', 40);
        $candidate = str_repeat('b', 40);
        $this->host->enrollRelease($installed, $candidate);
        $this->host->enrollBuilds(['app/Version.php' => $installed]);
        $this->host->enrollReleaseGate();
        $this->host->setMockFile('release-tree', "100644 blob {$candidate}\tapp/Version.php\n");
        $this->host->setMockFile('release-diff', "M\tdatabase/migrations/next.php\n");
        $this->host->setMockFile('git-blob-'.$candidate, "<?php\n");
        $this->host->setMockFile('service-app-new-id', self::DISPOSABLE);
        $this->host->setMockFile('service-app-old-id', self::APP);
        $this->host->setMockFile('container-'.self::DISPOSABLE.'-spec', 'candidate-spec');
        $this->host->setMockFile('container-'.self::DISPOSABLE.'-status', 'unhealthy');

        $this->runPass();
        $this->runPass();

        $this->assertCount(1, $this->installation->docker->callsHolding('php artisan migrate:fresh --force'));
        $this->assertTrue($this->installation->docker->wasRequested('pg_restore', '--no-owner'));
        $this->assertSame($installed, $this->host->reading('database-baseline'));
        $this->assertSame($installed, $this->host->reading('installed-commit'));
        $this->assertSame('open', $this->host->reading('runtime-admission'));
    }

    public function test_it_refuses_a_protected_export_before_an_engine_mutation(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $this->host->admitExport('orchard', 'protected', $this->host->generation);
        $this->runPass();

        $this->assertSame('deferred', $this->host->reading('export-status'));
        $this->assertFalse($this->installation->docker->wasRequested('--no-deps', 'agent-docker'));
    }

    public function test_a_repeated_project_grant_returns_its_receipt_without_remounting(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $source = $this->host->home.'/project $src';
        File::makeDirectory($source, 0700);
        $receipt = implode("\n", ['orchard', 'work', self::APP]);
        $this->host->admitExport('orchard', 'work', $source, $receipt);
        $this->runPass();
        $this->runPass();

        $this->assertSame($receipt, $this->host->reading('export-receipt'));
        $this->assertFalse($this->installation->docker->wasRequested('--no-deps', 'agent-docker'));
    }

    public function test_it_defers_remounting_when_a_session_holds_the_shared_inode(): void
    {
        $this->host->admitRuntime(['agent-docker' => 'daemon-spec']);
        $this->container('agent-docker', self::APP, 'daemon-spec', 'healthy');
        $source = $this->host->home.'/project';
        File::makeDirectory($source, 0700);
        $this->host->admitExport('orchard', 'work', $source);
        $lock = new SplFileObject($this->host->enrollExportLock());
        $this->assertTrue($lock->flock(LOCK_SH));

        try {
            $this->runPass();
        } finally {
            $lock->flock(LOCK_UN);
        }

        $this->assertSame('deferred', $this->host->reading('export-status'));
        $this->assertFalse($this->installation->docker->wasRequested('--no-deps', 'agent-docker'));
    }

    public function test_it_commits_an_admitted_mount_with_a_literal_dollar_and_never_remounts_it(): void
    {
        $this->host->admitRuntime(['agent-docker' => 'daemon-spec']);
        $this->container('agent-docker', self::APP, 'daemon-spec', 'healthy');
        $this->host->setMockFile('service-agent-docker-new-id', self::DISPOSABLE);
        $this->host->setMockFile('container-'.self::DISPOSABLE.'-spec', 'export-spec');
        $this->host->setMockFile('container-'.self::DISPOSABLE.'-status', 'healthy');
        $source = $this->host->home.'/project $src';
        File::makeDirectory($source, 0700);
        $this->host->admitExport('orchard', 'work', $source);
        $this->host->enrollExportLock();

        $before = [
            'Image' => 'sha256:'.self::CREDENTIALS,
            'Config' => ['Hostname' => 'before', 'Labels' => []],
            'HostConfig' => [],
            'NetworkSettings' => ['Networks' => []],
            'Mounts' => [],
        ];
        $after = $before;
        $after['Mounts'][] = [
            'Type' => 'bind',
            'Source' => $source,
            'Destination' => '/srv/journal/project-exports/work',
        ];
        $this->host->setMockFile('container-'.self::APP.'-inspection', json_encode($before, JSON_THROW_ON_ERROR));
        $this->host->setMockFile('container-'.self::DISPOSABLE.'-inspection', json_encode($after, JSON_THROW_ON_ERROR));

        $this->runPass();
        $this->runPass();

        $receipt = implode("\n", ['orchard', 'work', self::DISPOSABLE]);
        $this->assertSame(
            'open',
            $this->host->reading('session-admission'),
            implode("\n", $this->installation->docker->calls()),
        );
        $this->assertSame($receipt, $this->host->reading('export-receipt'));
        $this->assertCount(1, $this->installation->docker->callsHolding('up -d --no-deps --wait agent-docker'));
    }

    private function container(string $service, string $id, string $specification, string $status): void
    {
        $this->host->admitServiceContainer($service, $id);
        $this->host->setMockFile('service-'.$service.'-id', $id);
        $this->host->setMockFile('container-'.$id.'-spec', $specification);
        $this->host->setMockFile('container-'.$id.'-status', $status);
    }

    private function runPass(): void
    {
        $runner = $this->host->start();
        $runner->stop();
    }
}
