<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Cache\Repository;

/**
 * Takes the mark of its machine from the program beside a driver.
 */
final readonly class WaiterMachine
{
    private const string KEY = 'terminals.machine-seen.';

    private const int SEEN_SECONDS = 86400;

    public function __construct(private CommandBus $commands, private Repository $cache) {}

    /**
     * Keeps the mark on the chat of the run when it has none, looking once a day for each run.
     *
     * @param  string  $runId
     * @param  string  $machineMark
     * @param  Option<string>  $machineName
     * @param  Option<string>  $machineStart
     * @return void
     */
    public function keep(string $runId, string $machineMark, Option $machineName = new None(), Option $machineStart = new None()): void
    {
        if (! $this->cache->add(self::KEY.$runId, true, self::SEEN_SECONDS)) {
            return;
        }

        foreach (TerminalChat::query()->forRun($runId)->option() as $chat) {
            if ($chat->machine_start->isDefined()) {
                continue;
            }

            $this->commands->dispatch(new RecordTerminalMachineCommand($chat->id, $machineMark, $machineName, $machineStart));

            if ($machineStart->isEmpty()) {
                continue;
            }

            TerminalChat::query()->forOwner($chat->owner_id)->connected()
                ->where('machine_mark', $machineMark)->whereNotNull('machine_start')
                ->where('machine_start', '!=', $machineStart->get())->whereKeyNot($chat->id)
                ->chunkById(100, function ($others) use ($chat): void {
                    foreach ($others as $other) {
                        $this->commands->dispatch(new EndQuietTerminalRunCommand($other->id, new Some($chat->id)));
                    }
                });
        }
    }
}
