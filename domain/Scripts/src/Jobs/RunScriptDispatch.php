<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\DispatchableCommand;
use Domain\Scripts\Runs\ScriptChain;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Runs the command a script dispatched, as the actor the script ran for.
 */
final readonly class RunScriptDispatch implements Job, ShouldQueue
{
    /**
     * @param  class-string<DispatchableCommand>  $command
     * @param  object  $values
     */
    public function __construct(public string $command, public object $values) {}

    /**
     * Runs the command one step deeper in the chain of scripts.
     */
    public function handle(Container $container, ScriptChain $chain): void
    {
        $command = $container->make($this->command);

        $chain->attempt(WordOf::of($command)->key, fn () => $command->run($this->values));
    }
}
