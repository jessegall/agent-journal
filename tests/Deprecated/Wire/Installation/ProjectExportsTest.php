<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use Illuminate\Support\Facades\File;
use SplFileObject;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\HostSupervisorTestCase;

#[OverTheWire]
final class ProjectExportsTest extends HostSupervisorTestCase
{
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
        $actual = $this->host->reading('session-admission');
        $this->assertSame(
            'open',
            $actual,
            implode("\n", $this->installation->docker->calls()),
        );
        $this->assertSame($receipt, $this->host->reading('export-receipt'));
        $this->assertCount(1, $this->installation->docker->callsHolding('up -d --no-deps --wait agent-docker'));
    }
}
