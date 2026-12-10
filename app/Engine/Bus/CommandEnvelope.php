<?php

declare(strict_types=1);

namespace App\Engine\Bus;

/**
 * A command on its way through the bus's middleware: the command, the handler that takes it and the arguments of the
 * handler's handle(), filled in by the middleware.
 */
final readonly class CommandEnvelope
{
    /**
     * @param  class-string<CommandHandler>  $handler
     * @param  list<mixed>  $arguments
     */
    public function __construct(public Command $command, public string $handler, public array $arguments = []) {}

    /**
     * Gives the same envelope with the handler's arguments set.
     *
     * @param  list<mixed>  $arguments
     */
    public function withArguments(array $arguments): self
    {
        return clone ($this, ['arguments' => $arguments]);
    }
}
