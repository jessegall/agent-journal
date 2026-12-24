<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\Options\Some;
use Domain\JournalLinks\Data\UpdateTunnelAccessData;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Domain\JournalLinks\Tunnels\RunningTunnel;
use Domain\JournalLinks\Tunnels\TunlerClient;
use Domain\JournalLinks\Tunnels\TunnelLineReader;
use Illuminate\Process\FakeInvokedProcess;
use Illuminate\Process\FakeProcessDescription;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RunningTunnel::class)]
final class RunningTunnelTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    private const string UP = '06:01:00 tunnel up: https://journal-abc.tunler.example -> web:54707';

    public function test_closing_the_tunnel_has_its_program_end(): void
    {
        $process = $this->process(Process::describe()->output(self::UP)->runsFor(5));

        $this->running($process, $this->tunnel())->close();

        $this->assertTrue($process->hasReceivedSignal(SIGTERM));
    }

    public function test_a_program_that_ended_leaves_the_tunnel_stopped(): void
    {
        $running = $this->running($this->process(Process::describe()->output(self::UP)), $this->tunnel());

        $reading = $running->reading();

        $this->assertSame(TunnelStatus::Stopped, $reading->state);
        $this->assertEquals(new Some('https://journal-abc.tunler.example'), $reading->address);
    }

    public function test_a_refused_key_stays_refused_after_the_program_ended(): void
    {
        $refusal = Process::describe()->errorOutput('rejected by server: invalid or missing key (401 Unauthorized)');

        $reading = $this->running($this->process($refusal), $this->tunnel())->reading();

        $this->assertSame(TunnelStatus::Refused, $reading->state);
    }

    public function test_it_serves_no_tunnel_that_is_opened_with_something_else(): void
    {
        $tunnel = $this->tunnel();
        $running = $this->running($this->process(Process::describe()->runsFor(5)), $tunnel);

        $this->assertTrue($running->serves($tunnel));

        $moved = JournalTunnel::of(TunnelProvider::Tunler);

        $access = UpdateTunnelAccessData::new(server: new Some('other.example'));

        $this->seedAsCommand(static fn () => $moved->updateAccess($access));

        $this->assertFalse($running->serves($moved));
    }

    /**
     * A chosen tunnel of Tunler.
     */
    private function tunnel(): JournalTunnel
    {
        $this->actingOwner();

        $this->fakeSecrets();

        return $this->chosenTunnel(TunnelProvider::Tunler);
    }

    /**
     * A process that prints and ends as described.
     */
    private function process(FakeProcessDescription $described): FakeInvokedProcess
    {
        return new FakeInvokedProcess('tunler', $described);
    }

    /**
     * The tunnel with the process as its program.
     */
    private function running(FakeInvokedProcess $process, JournalTunnel $tunnel): RunningTunnel
    {
        $lines = new TunnelLineReader($this->app->make(TunlerClient::class));

        $process->withOutputHandler($lines->record(...));

        return new RunningTunnel($process, $lines, $tunnel);
    }
}
