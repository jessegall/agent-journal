<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Carbon\CarbonImmutable;
use Domain\JournalLinks\Commands\NoteTunnelSeen\NoteTunnelSeenCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Listeners\WriteMachineTunnel;
use Domain\JournalLinks\Models\JournalTunnel;
use Override;

/**
 * Keeps the tunnel the user chose open: it starts its program, follows what that prints, starts one that ended again
 * and closes it once the user does. While no tunnel is chosen, nothing runs.
 */
final class TunnelKeeper implements BackgroundWork
{
    /**
     * After how many seconds a program that ended is started again.
     */
    private const int SECONDS_BEFORE_NEXT = 60;

    /**
     * The program that runs now.
     *
     * @var Option<RunningTunnel>
     */
    private Option $running;

    /**
     * Until when a program that ended is left alone.
     */
    private CarbonImmutable $restsUntil;

    private bool $hasWrittenSwitch = false;

    public function __construct(
        private readonly TunnelStarter $starter,
        private readonly TunnelFinder $services,
        private readonly CommandBus $commands,
        private readonly WriteMachineTunnel $switch,
    ) {
        $this->running = new None();
        $this->restsUntil = CarbonImmutable::now();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(): void
    {
        if (! $this->hasWrittenSwitch) {
            $this->switch->write();

            $this->hasWrittenSwitch = true;
        }

        $wanted = JournalTunnel::query()
            ->turnedOn()
            ->option()
            ->filter(static fn (JournalTunnel $tunnel): bool => $tunnel->isSignedIn());

        $service = $wanted->flatMap(fn (JournalTunnel $tunnel): Option => $this->services->find($tunnel->provider));

        if ($service->isEmpty()) {
            $this->close();

            return;
        }

        $this->keepOpen($service->get(), $wanted->get());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(): void
    {
        foreach ($this->running as $running) {
            $this->record($running->tunnel, TunnelStatus::Starting);
        }

        $this->close();
    }

    /**
     * Follows the program of the tunnel, or starts it when it has to.
     */
    private function keepOpen(Tunnel $service, JournalTunnel $tunnel): void
    {
        $current = $this->running->filter(static fn (RunningTunnel $running): bool => $running->serves($tunnel));

        foreach ($current as $running) {
            $this->follow($running, $tunnel);

            return;
        }

        if ($this->isDue($tunnel)) {
            $this->start($service, $tunnel);
        }
    }

    /**
     * Whether the program starts now: at once when the user has it start, and otherwise after a rest. A key the service
     * refused is not tried again, nor is a name of someone else.
     */
    private function isDue(JournalTunnel $tunnel): bool
    {
        return match ($tunnel->state) {
            TunnelStatus::Starting, TunnelStatus::Open => true,
            TunnelStatus::Refused => false,
            TunnelStatus::Stopped => ! $tunnel->isNameTaken() && $this->restsUntil->isPast(),
        };
    }

    /**
     * Starts the program in place of the one that ran. What that one opened is closed until this one opens it again.
     */
    private function start(Tunnel $service, JournalTunnel $tunnel): void
    {
        $this->close();

        $this->rest();

        if ($tunnel->state->isNot(TunnelStatus::Starting)) {
            $this->record($tunnel, TunnelStatus::Starting);
        }

        try {
            $this->running = new Some($this->starter->start($service, $tunnel));
        } catch (SecretUnreadable) {
            $this->report($tunnel, TunnelReading::closedFor(TunnelFault::KeyLost, TunnelStatus::Refused));
        } catch (SecretServiceUnreachable) {
            $this->record($tunnel, TunnelStatus::Stopped);
        }
    }

    /**
     * Keeps what the program shows now, and lets go of one that ended.
     */
    private function follow(RunningTunnel $running, JournalTunnel $tunnel): void
    {
        $reading = $running->reading();

        if ($tunnel->differsFrom($reading)) {
            $this->report($tunnel, $reading);
        }

        $isFinal = $reading->fault
            ->filter(static fn (TunnelFault $fault): bool => in_array($fault, [TunnelFault::InUse, TunnelFault::NameTaken], true))
            ->isDefined();

        if ($isFinal) {
            $this->close();

            $this->rest();

            return;
        }

        if (! $running->isRunning()) {
            $this->running = new None();

            $this->rest();

            return;
        }

        if ($tunnel->isOpen() && $tunnel->isSightingDue()) {
            $this->commands->dispatch(new NoteTunnelSeenCommand($tunnel->id));
        }
    }

    /**
     * Closes the tunnel whose program runs.
     */
    private function close(): void
    {
        foreach ($this->running as $running) {
            $running->close();
        }

        $this->running = new None();
    }

    /**
     * Leaves the program alone for a while.
     */
    private function rest(): void
    {
        $this->restsUntil = CarbonImmutable::now()->addSeconds(self::SECONDS_BEFORE_NEXT);
    }

    /**
     * Keeps that the tunnel is in the state, with the address it had.
     */
    private function record(JournalTunnel $tunnel, TunnelStatus $state): void
    {
        $this->report($tunnel, new TunnelReading($state));
    }

    /**
     * Keeps how the tunnel is.
     */
    private function report(JournalTunnel $tunnel, TunnelReading $reading): void
    {
        $this->commands->dispatch(new RecordTunnelStateCommand($tunnel->id, $reading));
    }
}
