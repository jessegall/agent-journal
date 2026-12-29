<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Domains\Ids;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\MachineFilters;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Commands\ReportMachineWait\ReportMachineWaitCommand;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalExpiryClock;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ends the run of each connected terminal chat whose driver gave no sign for so long that its terminal is gone, as a
 * crash leaves no hook to end it. A chat that is quiet for less, as during a sleep or without a network, goes on when
 * it is back.
 */
#[RunEvery(1)]
final class EndQuietTerminalRun implements BusMessage, ShouldQueue
{
    /**
     * The most chats ended in one round; the rest follows the next minute.
     */
    private const int ROUND_LIMIT = 100;

    /**
     * Ends the run of each connected terminal that is gone, in one round; the chat goes offline when its run ends.
     */
    public function handle(CommandBus $commands, TerminalExpiryClock $clock, MachinesApi $machines): void
    {
        $clock->tick();

        if (! $clock->mayExpire(false)) {
            return;
        }

        $checkMachines = $clock->mayExpire(true);
        $time = now();

        $chatIds = TerminalChat::query()
            ->goneAt($time, $checkMachines)
            ->oldest('connected_until')
            ->limit(self::ROUND_LIMIT)
            ->pluck('id');

        foreach ($chatIds as $chatId) {
            $commands->dispatch(new EndQuietTerminalRunCommand($chatId));
        }

        $quiet = $machines->findMany(MachineFilters::quiet(), new Ids());

        $waiting = MachineAgent::query()->usingRoom()->whereNull('wait_reported_at')->whereIn('machine_id', $quiet)
            ->oldest('id')->limit(self::ROUND_LIMIT)->pluck('id');

        foreach ($waiting as $runId) {
            $commands->dispatch(new ReportMachineWaitCommand($runId));
        }
    }
}
