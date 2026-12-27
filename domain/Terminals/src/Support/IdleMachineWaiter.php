<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Data\MachineReplyData;
use Domain\Terminals\Enums\MachineStatus;
use Domain\Terminals\Models\Machine;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Sleep;

/**
 * Holds one authenticated idle worker request until its machine has work.
 */
final readonly class IdleMachineWaiter
{
    private const int WAIT_SECONDS = 25;

    public function __construct(private Repository $cache, private CommandBus $commands) {}

    /**
     * Waits briefly for a change before returning the latest authenticated report.
     */
    public function wait(ReportMachineCommand $command, MachineReplyData $reply): MachineReplyData
    {
        $store = $this->cache->getStore();

        if (! $store instanceof LockProvider || ! $reply->isIdle()) {
            return $reply;
        }

        $lock = $store->lock('machine-wait:'.$command->machineId, self::WAIT_SECONDS + 5);

        if (! $lock->get()) {
            return $reply;
        }

        try {
            for ($second = 0; $second < self::WAIT_SECONDS; $second++) {
                Sleep::for(1)->second();

                if ($this->hasChanged($command->machineId)) {
                    return $this->commands->dispatch($command);
                }
            }
        } finally {
            $lock->release();
        }

        return $reply;
    }

    /**
     * Whether a new report could return work or refuse the connection.
     */
    private function hasChanged(string $machineId): bool
    {
        $machine = Machine::findById($machineId);

        return $machine->isEmpty() || self::mustReport($machine->get());
    }

    /**
     * Whether this machine has active work or its connection changed.
     */
    private static function mustReport(Machine $machine): bool
    {
        return $machine->status()->isNot(MachineStatus::Online) || $machine->room()->agents > 0;
    }
}
