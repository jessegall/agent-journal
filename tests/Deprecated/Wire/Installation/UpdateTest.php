<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\HostSupervisorTestCase;

#[OverTheWire]
final class UpdateTest extends HostSupervisorTestCase
{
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
}
