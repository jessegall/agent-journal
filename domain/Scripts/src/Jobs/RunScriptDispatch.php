<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Scripts\Runs\ScriptChain;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Runs a command a script dispatched, as the actor the script ran for; a refusal is logged and never fails what the
 * script ran on.
 */
final readonly class RunScriptDispatch implements BusMessage, ShouldQueue
{
    public function __construct(public Command $command) {}

    /**
     * Dispatches the command, and logs why the journal refused it or could not find what it names.
     */
    public function handle(CommandBus $commands, ScriptChain $chain): void
    {
        try {
            $chain->deeper(fn (): mixed => $commands->dispatch($this->command));
        } catch (DomainRefusal|ValidationException|ModelNotFoundException $refusal) {
            Log::info('A command a script dispatched was refused', [
                'command' => $this->command::class,
                'reason' => $refusal->getMessage(),
            ]);
        }
    }
}
