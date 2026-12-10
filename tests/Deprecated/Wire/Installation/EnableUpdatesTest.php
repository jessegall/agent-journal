<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\HostSupervisorTestCase;

#[OverTheWire]
final class EnableUpdatesTest extends HostSupervisorTestCase
{
    public function test_updates_require_an_independently_reviewed_host_request(): void
    {
        $environment = [...$this->host->dockerEnvironment(), 'JOURNAL_HOST_REQUEST' => false];
        $updates = new Process(['sh', base_path('enable-updates.sh')], $this->host->home, $environment);

        $this->assertNotSame(0, $updates->run());
        $this->assertSame([], $this->installation->docker->calls());
    }
}
