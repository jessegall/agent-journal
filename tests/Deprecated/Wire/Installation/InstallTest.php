<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\HostSupervisorTestCase;
use Tests\Deprecated\Support\Installation\MockHostEnrollment;

#[OverTheWire]
final class InstallTest extends HostSupervisorTestCase
{
    public function test_installation_refuses_unknown_engine_evidence_before_a_password_or_checkout_change(): void
    {
        $enrollment = new MockHostEnrollment($this->host);
        $checkout = $enrollment->installation.'/keep';
        File::put($checkout, 'original');
        $this->host->setMockFile('engine-down');
        $process = $enrollment->bootstrap('install.sh');

        $this->assertNotSame(0, $process->run());
        $this->assertSame('original', File::get($checkout));
        $this->assertSame([], File::directories($enrollment->registry));
        $this->assertFalse($this->installation->docker->wasRequested('volume create'));
    }

    public function test_installation_without_the_host_request_preserves_the_checkout(): void
    {
        $environment = [...$this->host->dockerEnvironment(), 'JOURNAL_HOST_REQUEST' => false];
        $process = new Process(['sh', base_path('install.sh')], $this->host->home, $environment);

        $this->assertNotSame(0, $process->run());
        $this->assertSame([], $this->installation->docker->calls());
    }
}
