<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Options\Option;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Contracts\Process\InvokedProcess;

/**
 * The program of a tunnel that was started, with what the tunnel was opened with.
 */
final readonly class RunningTunnel
{
    public function __construct(
        private InvokedProcess $process,
        private TunnelLineReader $lines,
        public JournalTunnel $tunnel,
    ) {}

    /**
     * Whether the program still runs, after what it printed since the last time was read.
     */
    public function isRunning(): bool
    {
        if ($this->process->running()) {
            return true;
        }

        $this->lines->finish();

        return false;
    }

    /**
     * How the tunnel is by its program. One whose program ended is stopped, unless the service refused its key.
     */
    public function reading(): TunnelReading
    {
        $isRunning = $this->isRunning();
        $newest = $this->lines->newest;

        if ($isRunning || $newest->state->is(TunnelStatus::Refused)) {
            return $newest;
        }

        $didNotStart = Option::when($newest->state->is(TunnelStatus::Starting), TunnelFault::DidNotStart);
        $fault = $newest->fault->orElse($didNotStart);

        return new TunnelReading(
            TunnelStatus::Stopped,
            $newest->address,
            $newest->isAddressKept,
            $fault,
            $newest->isRemembered,
        );
    }

    /**
     * Whether the program still does for the tunnel: it was started with the sign-in the tunnel has now, and nobody
     * had the tunnel start again after the program answered.
     */
    public function serves(JournalTunnel $tunnel): bool
    {
        $hasStarted = $this->lines->newest->state->isNot(TunnelStatus::Starting);
        $isStartedAgain = $hasStarted && $tunnel->state->is(TunnelStatus::Starting);

        return ! $isStartedAgain
            && $this->tunnel->is($tunnel)
            && $this->tunnel->name === $tunnel->name
            && $this->tunnel->key_reference->isSameAs($tunnel->key_reference);
    }

    /**
     * Has the program close the tunnel and end. One that does not is ended once this object is gone.
     */
    public function close(): void
    {
        if ($this->process->running()) {
            $this->process->signal(SIGTERM);
        }
    }
}
