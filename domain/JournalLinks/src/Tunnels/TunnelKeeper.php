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
use Domain\JournalLinks\Jobs\CheckPublicAddress;
use Domain\JournalLinks\Listeners\WriteMachineTunnel;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Keeps the tunnel the user chose open: it starts its program, follows what that prints, starts one that ended again
 * and closes it once the user does. While no tunnel is chosen, nothing runs.
 */
final class TunnelKeeper implements BackgroundWork
{
    /**
     * After how many seconds a tunnel that stopped for a lasting reason is tried again.
     */
    private const int SECONDS_BEFORE_NEXT = 60;

    /**
     * How long a check of the public address is given before another is asked for.
     */
    private const int SECONDS_BETWEEN_CHECKS = 30;

    /**
     * Until when a check of the address that was asked for is waited on.
     */
    private CarbonImmutable $checkedUntil;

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

    /**
     * The failures for a reason that passes that followed on each other.
     *
     * @var Option<FailedStarts>
     */
    private Option $failed;

    private bool $hasWrittenSwitch = false;

    public function __construct(
        private readonly TunnelStarter $starter,
        private readonly TunnelFinder $services,
        private readonly CommandBus $commands,
        private readonly WriteMachineTunnel $switch,
        private readonly Dispatcher $jobs,
        private readonly LoggerInterface $log,
    ) {
        $this->running = new None();
        $this->failed = new None();
        $this->restsUntil = CarbonImmutable::now();
        $this->checkedUntil = CarbonImmutable::now();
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
     * Whether the program starts now: at once when the user has it start, and otherwise after a pause. A key the service
     * refused is not tried again, nor is a name of someone else.
     */
    private function isDue(JournalTunnel $tunnel): bool
    {
        return match ($tunnel->state) {
            TunnelStatus::Starting => ! $this->restsUntil->isFuture() || ! $this->hasFailed($tunnel),
            TunnelStatus::Open => true,
            TunnelStatus::Refused => false,
            TunnelStatus::Stopped => ! $tunnel->isNameTaken() && ! $this->restsUntil->isFuture(),
        };
    }

    /**
     * Starts the program in place of the one that ran. What that one opened is closed until this one opens it again.
     */
    private function start(Tunnel $service, JournalTunnel $tunnel): void
    {
        $this->close();

        if ($tunnel->state->isNot(TunnelStatus::Starting)) {
            $this->record($tunnel, TunnelStatus::Starting);

            $this->carryFailures($tunnel->refresh());
        }

        try {
            $this->running = new Some($this->starter->start($service, $tunnel));
        } catch (SecretUnreadable) {
            $this->report($tunnel, TunnelReading::closedFor(TunnelFault::KeyLost, TunnelStatus::Refused));
        } catch (SecretServiceUnreachable) {
            $this->fail($tunnel, TunnelReading::closedFor(TunnelFault::KeyUnavailable));
        }
    }

    /**
     * Keeps what the program shows now, and lets go of one that ended or that no longer can open.
     */
    private function follow(RunningTunnel $running, JournalTunnel $tunnel): void
    {
        $reading = $running->reading();

        if ($this->isOver($running, $reading)) {
            $this->close();

            $this->fail($tunnel, $reading);

            return;
        }

        if ($tunnel->differsFrom($reading)) {
            $this->report($tunnel, $reading);
        }

        if ($tunnel->isOpen() && $tunnel->isSightingDue()) {
            $this->commands->dispatch(new NoteTunnelSeenCommand($tunnel->id));
        }

        $this->checkAddress($tunnel);
    }

    /**
     * Has a worker open the public address of an open tunnel when that is due, as the request may wait.
     */
    private function checkAddress(JournalTunnel $tunnel): void
    {
        $tunnel->refresh();

        if (! $tunnel->isOpen() || ! $tunnel->isReachDue() || $this->checkedUntil->isFuture()) {
            return;
        }

        $this->checkedUntil = CarbonImmutable::now()->addSeconds(self::SECONDS_BETWEEN_CHECKS);

        $this->jobs->dispatch(new CheckPublicAddress($tunnel->id));
    }

    /**
     * Whether the program ended, or has to be ended for what it says.
     */
    private function isOver(RunningTunnel $running, TunnelReading $reading): bool
    {
        return $this->isFinal($reading) || ! $running->isRunning();
    }

    /**
     * Whether the program is ended for what it says, as it can't open the address.
     */
    private function isFinal(TunnelReading $reading): bool
    {
        return $reading->fault
            ->filter(static fn (TunnelFault $fault): bool => $fault->isOneOf(TunnelFault::InUse, TunnelFault::NameTaken))
            ->isDefined();
    }

    /**
     * Sets the next try after a tunnel that did not stay open. A start that failed for a reason that passes is tried
     * a few times before it is kept.
     */
    private function fail(JournalTunnel $tunnel, TunnelReading $reading): void
    {
        $isPassing = $reading->fault->filter(static fn (TunnelFault $fault): bool => $fault->isPassing())->isDefined();

        if (! $isPassing) {
            $this->failed = new None();

            $this->rest(self::SECONDS_BEFORE_NEXT);

            $this->report($tunnel, $reading);

            return;
        }

        $failed = FailedStarts::after($tunnel->asResource(), $this->failed);

        $this->failed = new Some($failed);

        $this->rest($failed->pause());

        $isTriedQuietly = $tunnel->state->is(TunnelStatus::Starting) && $failed->isQuiet() && ! $reading->hasOpened();

        if (! $isTriedQuietly && $tunnel->differsFrom($reading)) {
            $this->report($tunnel, $reading);
        }
    }

    /**
     * Whether a start of the tunnel as it is asked now failed already.
     */
    private function hasFailed(JournalTunnel $tunnel): bool
    {
        $resource = $tunnel->asResource();

        return $this->failed->filter(static fn (FailedStarts $failed): bool => $failed->isFor($resource))->isDefined();
    }

    /**
     * Keeps the count of failures when the tunnel is set to start again by itself.
     */
    private function carryFailures(JournalTunnel $tunnel): void
    {
        $resource = $tunnel->asResource();

        $this->failed = $this->failed->map(static fn (FailedStarts $failed): FailedStarts => $failed->carriedTo($resource));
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
    private function rest(int $seconds): void
    {
        $this->restsUntil = CarbonImmutable::now()->addSeconds($seconds);
    }

    /**
     * Keeps that the tunnel is in the state, with the address it had.
     */
    private function record(JournalTunnel $tunnel, TunnelStatus $state): void
    {
        $this->report($tunnel, new TunnelReading($state));
    }

    /**
     * Keeps how the tunnel is, and logs why one is not open.
     */
    private function report(JournalTunnel $tunnel, TunnelReading $reading): void
    {
        $isClosed = $reading->state->is(TunnelStatus::Stopped) || $reading->state->is(TunnelStatus::Refused);

        if ($isClosed) {
            $this->log->warning('A tunnel is not open.', [
                'provider' => $tunnel->provider,
                'reason' => $reading->fault->map(static fn (TunnelFault $fault): string => $fault->value)
                    ->getOrElse($reading->state->value),
            ]);
        }

        $this->commands->dispatch(new RecordTunnelStateCommand($tunnel->id, $reading));
    }
}
