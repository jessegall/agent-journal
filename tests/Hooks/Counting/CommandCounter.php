<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

use App\Engine\Bus\Command;
use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Contracts\CommandMiddleware;
use App\Engine\Bus\Middleware\BindAuthenticatedActorMiddleware;
use Closure;
use Override;

/**
 * Counts each command of the bus with what it takes, in front of the first step a command passes.
 */
final readonly class CommandCounter implements CommandMiddleware
{
    /**
     * @param  BindAuthenticatedActorMiddleware  $first
     * @param  WorkCounts  $counts
     * @param  Closure(): void  $write  writes the counts down
     */
    public function __construct(private BindAuthenticatedActorMiddleware $first, private WorkCounts $counts, private Closure $write) {}

    /**
     * The command as the step it stands before would bind it, which the bus asks for when a handler stages data.
     *
     * @param  Command<*>  $command
     * @return Command<*>
     */
    public function bound(Command $command): Command
    {
        return $this->first->bound($command);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handle(CommandCall $call, Closure $next): mixed
    {
        $name = class_basename($call->command);

        $this->counts->count('commands', $name);
        $this->counts->begin();

        try {
            return $this->first->handle($call, $next);
        } finally {
            $this->counts->finish("command {$name}");

            if (! $this->counts->isInside()) {
                ($this->write)();
            }
        }
    }
}
