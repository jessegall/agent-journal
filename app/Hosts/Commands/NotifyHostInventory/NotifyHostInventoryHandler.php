<?php

declare(strict_types=1);

namespace App\Hosts\Commands\NotifyHostInventory;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Hosts\Commands\RemoveHostContainer\RemoveHostContainerCommand;
use App\Hosts\Exceptions\HostProtocolUnsupported;
use App\Hosts\HostInstructionPlacement;
use App\Hosts\Protocol\HostRefusal;
use App\Hosts\Protocol\Payloads\HostInventoryProcessPayload;
use App\Models\Hosts\HostInstruction;
use App\Models\Hosts\HostProcess;
use App\Models\Projects\HostDriverImage;
use App\Time\Contracts\ServerClock;
use Generator;

/**
 * After a host started: keeps the processes it still runs, loses the rest, removes containers no live process runs in,
 * and refuses its claimed input instructions, so keys meant before the restart never land after it. A process opened
 * after the host built its inventory is left alone.
 */
#[AtomicChildren('Left containers are removed in the same inventory write that loses their processes.')]
final readonly class NotifyHostInventoryHandler implements CommandHandler
{
    public function __construct(
        private HostInstructionPlacement $placement,
        private ServerClock $clock,
    ) {}

    /**
     * @return Generator<int, RemoveHostContainerCommand, string, void>
     */
    public function handle(NotifyHostInventoryCommand $command): Generator
    {
        $host = $this->placement->orderingHost($command->hostId);
        $inventory = $command->inventory;

        $expected = $host->expectedProtocol();

        if ($inventory->protocol !== $expected) {
            throw HostProtocolUnsupported::forHost($host->id, $inventory->protocol, $expected);
        }

        $reported = array_column(
            array_map(fn (HostInventoryProcessPayload $process) => [
                $process->processId,
                $process,
            ], $inventory->processes),
            1,
            0,
        );

        $now = $this->clock->now();
        $host->recordProtocol($inventory->protocol);
        $host->recordCapabilities($inventory->capabilities);
        $host->forgetAllowedImages();

        // A restarted host holds no allow and no check it had in flight, so every image of it is allowed again.
        foreach (HostDriverImage::findAdmittedOn($host->id) as $image) {
            $image->reallow();
        }

        $host->recordRelease($inventory->release);

        // A refusal stands for the release that made it: under another one the image is built and checked again.
        foreach (HostDriverImage::findRefusedBeforeOn($host->id, $inventory->release) as $image) {
            $image->reconsider();
        }

        $liveProcesses = HostProcess::findLiveOn($host);

        foreach ($liveProcesses as $process) {
            $held = $reported[$process->id] ?? null;

            if ($held === null && $process->isOpenedBy($inventory->answeredThrough)) {
                $process->lose('the host restarted without it', $now);
            }

            if ($held !== null && ! $held->isAlive) {
                $process->lose('the host restarted and holds it no longer running', $now);
            }

            if ($held?->isAlive === true && $process->hasLostOutputOf($held->spoolOffset)) {
                $process->lose('the host restarted without the output it had already sent', $now);
            }
        }

        // A container no process still live runs in was left by a crash, a lost answer or a process the journal forgot;
        // one of a session the journal already ended is fenced, so it is removed rather than taken up again.
        $stillLive = array_filter(
            $liveProcesses,
            fn (HostProcess $process) => $process->isLive() && ! $process->servesEndedSession(),
        );

        $heldContainers = array_map(fn (HostProcess $process) => $process->container_name, $stillLive);

        foreach (array_diff($inventory->containers, $heldContainers) as $leftContainer) {
            yield new RemoveHostContainerCommand($host->id, $leftContainer);
        }

        // An instruction the new process cannot carry out again ends here; any other goes to it, answered again from its
        // record.
        foreach (HostInstruction::findClaimedOf($host) as $instruction) {
            if (! $instruction->type->isOfferedAgainAfterRestart()) {
                $instruction->refuse(HostRefusal::HostRestarted, null, [], $now);

                continue;
            }

            $instruction->offerAgain();
        }
    }
}
