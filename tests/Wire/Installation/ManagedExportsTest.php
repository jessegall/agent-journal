<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\HostSupervisorTestCase;

#[OverTheWire]
final class ManagedExportsTest extends HostSupervisorTestCase
{
    public function test_a_managed_clone_cannot_create_a_host_export_without_a_grant(): void
    {
        $this->host->admitRuntime(['agent-docker' => 'daemon-spec']);
        $this->container('agent-docker', self::APP, 'daemon-spec', 'healthy');
        $this->host->admitExport('orchard', 'work', $this->host->home.'/managed-work');
        $this->host->enrollExportLock();
        $this->runPass();
        $this->runPass();

        $this->assertSame('deferred', $this->host->reading('export-status'));
        $this->assertFalse(File::exists($this->host->home.'/managed-work'));
        $this->assertFalse($this->installation->docker->wasRequested('up', '--no-deps', 'agent-docker'));
    }
}
