<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCalls;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CompletingCommand;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Records several hook calls of a run in their order, each once, and returns how many there were.
 *
 * @extends Command<int>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class RecordHookCallsCommand extends Command implements CompletingCommand
{
    /**
     * @param  string  $runId
     * @param  list<ObservedHookCall>  $observed
     */
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public array $observed,
    ) {}
}
