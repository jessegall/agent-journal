<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\GuardedCommandBus;
use App\Deprecated\Bus\Dtos\GuardedReply;
use App\Deprecated\Bus\Exceptions\CommandNotRegistered;
use App\Deprecated\States\Engine\Enums\CommandOriginStatus;
use App\Deprecated\Support\CommandRegistry;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Closure;
use Illuminate\Bus\Dispatcher;
use Illuminate\Contracts\Container\Container;
use PhpOption\Option;
use App\Deprecated\Bus\CommandOriginValidatorSupplier;
use App\Deprecated\Bus\MiddlewareRunner;
use App\Deprecated\Bus\LazyCommandHandler;
use App\Deprecated\Bus\CommandOriginValidator;

/**
 * The command bus of one request: a Laravel dispatcher of its own on this request's container, mapped to the registered
 * handlers and piped only through MiddlewareRunner. The shared dispatcher keeps its boot container under Octane, so
 * commands never go through it.
 *
 * @deprecated
 */
final readonly class LaravelCommandBus implements CommandBus, GuardedCommandBus
{
    private function __construct(
        private Dispatcher $dispatcher,
        private CommandRegistry $registry,
        private Container $container,
        private CommandOriginValidatorSupplier $origins,
    ) {}

    /**
     * The bus of one request: its own dispatcher with that request's container, mapped and piped.
     */
    public static function forRequest(
        Container $container,
        CommandRegistry $registry,
        CommandOriginValidatorSupplier $origins,
        MiddlewareRunner $middleware,
    ): self {
        $dispatcher = new Dispatcher($container);
        $dispatcher->map($registry->handlerMap());
        $dispatcher->pipeThrough([$middleware]);

        return new self($dispatcher, $registry, $container, $origins);
    }

    public function run(Command $command): Option
    {
        if (! $this->registry->has($command::class)) {
            throw CommandNotRegistered::for($command::class);
        }

        $reflectors = $this->container->make(ReflectorFactory::class);
        $handler = new LazyCommandHandler($this->container, $reflectors, $this->registry->handlerOf($command::class));
        $result = $this->dispatcher->dispatchSync($command, $handler);

        return self::optionOf($result);
    }

    /**
     * The handler's result as the caller gets it: an Option a handler returned as it is, any other value wrapped in
     * one, nothing as None.
     *
     * @return Option<mixed>
     */
    private static function optionOf(mixed $result): Option
    {
        if (self::isOption($result)) {
            return $result;
        }

        return Option::fromValue($result);
    }

    public function guardedReply(Command $command, Closure $validation): GuardedReply
    {
        return $this->origins->during(new CommandOriginValidator($command, $validation), fn () => $this->run($command));
    }

    public function runGuarded(Command $command, Closure $validation): CommandOriginStatus
    {
        return $this->guardedReply($command, $validation)->status;
    }

    /** @phpstan-assert-if-true Option<mixed> $result */
    private static function isOption(mixed $result): bool
    {
        return $result instanceof Option;
    }
}
