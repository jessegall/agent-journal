<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\GuardedCommandBus;
use App\Bus\Data\GuardedReply;
use App\Bus\Exceptions\CommandNotRegistered;
use App\States\Engine\Enums\CommandOriginStatus;
use App\Support\CommandRegistry;
use Closure;
use Illuminate\Bus\Dispatcher;
use Illuminate\Contracts\Container\Container;

/**
 * The command bus of one request: a Laravel dispatcher of its own on this request's container, mapped to the registered
 * handlers and piped only through MiddlewareRunner. The shared dispatcher keeps its boot container under Octane, so
 * commands never go through it.
 */
final readonly class LaravelCommandBus implements CommandBus, GuardedCommandBus
{
    private function __construct(
        private Dispatcher $dispatcher,
        private CommandRegistry $registry,
        private Container $container,
        private CommandOriginChecks $origins,
    ) {}

    /**
     * The bus of one request: its own dispatcher with that request's container, mapped and piped.
     */
    public static function forRequest(
        Container $container,
        CommandRegistry $registry,
        CommandOriginChecks $origins,
        MiddlewareRunner $middleware,
    ): self {
        $dispatcher = new Dispatcher($container);
        $dispatcher->map($registry->handlerMap());
        $dispatcher->pipeThrough([$middleware]);

        return new self($dispatcher, $registry, $container, $origins);
    }

    public function run(Command $command): mixed
    {
        if (! $this->registry->has($command::class)) {
            throw CommandNotRegistered::for($command::class);
        }

        return $this->dispatcher->dispatchSync(
            $command,
            new LazyCommandHandler($this->container, $this->registry->handlerOf($command::class)),
        );
    }

    public function guardedReply(Command $command, Closure $check): GuardedReply
    {
        return $this->origins->during(new CommandOriginCheck($command, $check), fn () => $this->run($command));
    }

    public function runGuarded(Command $command, Closure $check): CommandOriginStatus
    {
        return $this->guardedReply($command, $check)->status;
    }

    /**
     * Whether this bus's dispatcher has a handler for the command, as Laravel itself answers it.
     *
     * @param  Command<mixed>  $command
     */
    public function hasHandlerFor(Command $command): bool
    {
        return $this->dispatcher->hasCommandHandler($command);
    }
}
