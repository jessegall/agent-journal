<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\Exceptions\CommandReplacedWithOtherClass;
use App\Deprecated\Bus\Exceptions\CommandResultChanged;
use App\Deprecated\Bus\Exceptions\ContinuationCalledTwice;
use App\Deprecated\Bus\Exceptions\MiddlewareSkippedCommand;
use App\Deprecated\Bus\Exceptions\MiddlewareSwallowedFailure;
use Closure;
use Throwable;
use App\Deprecated\Bus\RegisteredMiddleware;
use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\ContinuationRecord;

/**
 * One module middleware held to the bus's contract: it calls the next step once, replaces the command only with a copy
 * of the same class it may replace, always runs the command, never swallows a failure and returns the result unchanged.
 * A middleware that refuses by throwing is let through.
 *
 * @deprecated
 */
final readonly class MiddlewareStep
{
    public function __construct(
        private CommandMiddleware $middleware,
        private RegisteredMiddleware $entry,
    ) {}

    /**
     * The module middleware the step runs.
     *
     * @return class-string
     */
    public function middlewareClass(): string
    {
        return $this->entry->middlewareClass();
    }

    /**
     * @param  Closure(CommandCall): mixed  $next
     */
    public function handle(CommandCall $call, Closure $next): mixed
    {
        $name = $this->entry->middlewareClass();
        $record = new ContinuationRecord();

        $middlewareReply = $this->middleware->handle(
            $call,
            fn (CommandCall $passed): mixed => $this->continueOnce($call, $passed, $next, $name, $record),
        );

        if (! $this->wasCalled($record)) {
            throw MiddlewareSkippedCommand::by($name);
        }

        if ($record->failure !== null) {
            throw MiddlewareSwallowedFailure::by($name, $record->failure);
        }

        if ($this->hasDifferentReply($middlewareReply, $record)) {
            throw CommandResultChanged::by($name);
        }

        return $middlewareReply;
    }

    private function assertValidReplacement(CommandCall $call, CommandCall $passed, string $name): void
    {
        if ($this->keepsSameCommand($passed, $call)) {
            return;
        }

        if ($this->changesCommandType($passed, $call)) {
            throw CommandReplacedWithOtherClass::for($call->name(), $passed->name());
        }
    }

    /**
     * Passes the command the middleware hands on to the next step, once, keeping its reply or its failure.
     */
    private function continueOnce(
        CommandCall $call,
        CommandCall $passed,
        Closure $next,
        string $name,
        ContinuationRecord $record,
    ): mixed {
        if ($this->wasCalled($record)) {
            throw ContinuationCalledTwice::by($name);
        }

        $record->wasCalled = true;
        $this->assertValidReplacement($call, $passed, $name);

        try {
            return $record->continuationReply = $next($passed);
        } catch (Throwable $failure) {
            $record->failure = $failure;

            throw $failure;
        }
    }

    private function hasDifferentReply(mixed $reply, ContinuationRecord $record): bool
    {
        return $reply !== $record->continuationReply;
    }

    private function keepsSameCommand(CommandCall $passed, CommandCall $call): bool
    {
        return $passed->command() === $call->command();
    }

    private function changesCommandType(CommandCall $passed, CommandCall $call): bool
    {
        return $passed->name() !== $call->name();
    }

    private function wasCalled(ContinuationRecord $record): bool
    {
        return (bool) ($record->wasCalled);
    }
}
