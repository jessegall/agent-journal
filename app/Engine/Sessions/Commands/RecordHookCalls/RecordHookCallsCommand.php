<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCalls;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CompletingCommand;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Support\Arr;

/**
 * Records several hook calls of a run in their order, each once, with the tools' refusals that waited behind them, and
 * returns how many hook calls there were.
 *
 * @extends Command<int>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class RecordHookCallsCommand extends Command implements CompletingCommand
{
    /**
     * @param  string  $runId
     * @param  list<ObservedHookCall|ToolRefusalData>  $observed  the calls and refusals, in the order they came
     */
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public array $observed,
    ) {}

    /**
     * The calls, in their order.
     *
     * @return list<HookCall>
     */
    public function calls(): array
    {
        return array_column($this->observedCalls(), 'call');
    }

    /**
     * The observed calls, without the refusals.
     *
     * @return list<ObservedHookCall>
     */
    public function observedCalls(): array
    {
        return array_values(array_filter(
            $this->observed,
            static fn (ObservedHookCall|ToolRefusalData $entry): bool => $entry instanceof ObservedHookCall,
        ));
    }

    /**
     * The calls with none of the ids, and the refusals, in their order.
     *
     * @param  list<string>  $recordedIds
     * @return list<ObservedHookCall|ToolRefusalData>
     */
    public function observedBeside(array $recordedIds): array
    {
        return array_values(Arr::reject(
            $this->observed,
            static fn (ObservedHookCall|ToolRefusalData $entry): bool => $entry instanceof ObservedHookCall
                && $entry->call->isAmong($recordedIds),
        ));
    }

    /**
     * The ids the journal gave the calls.
     *
     * @return list<string>
     */
    public function callIds(): array
    {
        $ids = [];

        foreach ($this->observedCalls() as $observed) {
            array_push($ids, ...$observed->call->hookId);
        }

        return $ids;
    }
}
