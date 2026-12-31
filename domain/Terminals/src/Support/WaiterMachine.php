<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * @return void
     */
    public function keep(string $runId, string $machineMark, Option $machineName = new None()): void
    {
        if (! $this->cache->add(self::KEY.$runId, true, self::SEEN_SECONDS)) {
            return;
        }

        foreach (TerminalChat::query()->forRun($runId)->option() as $chat) {
            $this->commands->dispatch(new RecordTerminalMachineCommand($chat->id, $machineMark, $machineName));
        }
    }
}
