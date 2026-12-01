<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockCheckout;
use Tests\TestCase;

/**
 * scripts/machine-host.sh run for real in a checkout whose Docker, Go and launchctl are mocks: it builds the host's
 * programs for the Mac, enrolls a local host named machine once, and starts it as a LaunchAgent with claude and gh on
 * its PATH; a run again enrolls nothing.
 */
#[OverTheWire]
final class MachineHostTest extends TestCase
{
    private MockCheckout $checkout;

    protected function setUp(): void
    {
        parent::setUp();

        $this->checkout = MockCheckout::withLocalHostScripts();
        $this->checkout->write('.env', "APP_PORT=54700\n");
    }

    protected function tearDown(): void
    {
        $this->checkout->remove();

        parent::tearDown();
    }

    public function test_a_first_run_builds_the_programs_enrolls_the_machine_and_starts_its_service(): void
    {
        $run = $this->checkout->runMachineHost();

        $this->assertSame(0, $run->getExitCode(), $run->getOutput().$run->getErrorOutput());
        $this->assertStringContainsString('./cmd/journal-hook', $this->checkout->goBuilds()[0]);
        $enroll = ['journal-runner', 'enroll', '--journal', 'http://localhost:54700', '--host', '01mockhost'];
        $state = ['--state', $this->checkout->home().'/.agent-journal-6/machine/state'];
        $this->assertContains(implode(' ', [...$enroll, ...$state]), $this->checkout->programCalls());
        $agent = File::get($this->checkout->home().'/Library/LaunchAgents/nl.journal.machine-host.plist');
        $this->assertStringContainsString($this->checkout->home().'/.agent-journal-6/machine/bin/journal-hook', $agent);
        $this->assertStringContainsString(dirname(base_path('tests/Support/Installation/bin/claude')), $agent);
        $this->assertCount(2, $this->checkout->launchctlCalls());
    }

    public function test_a_run_again_enrolls_nothing(): void
    {
        $this->checkout->runMachineHost();
        $calls = count($this->checkout->programCalls());

        $run = $this->checkout->runMachineHost();

        $this->assertSame(0, $run->getExitCode(), $run->getOutput().$run->getErrorOutput());
        $this->assertCount($calls, $this->checkout->programCalls());
    }

    public function test_a_database_that_no_longer_knows_the_machine_enrolls_it_again(): void
    {
        $this->checkout->runMachineHost();
        $calls = count($this->checkout->programCalls());
        $this->checkout->forgetHosts();

        $run = $this->checkout->runMachineHost();

        $this->assertSame(0, $run->getExitCode(), $run->getOutput().$run->getErrorOutput());
        $this->assertCount($calls + 1, $this->checkout->programCalls());
    }
}
