<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Exceptions\CommandReplacedWithOtherClass;
use App\Bus\Exceptions\CommandResultChanged;
use App\Bus\Exceptions\ContinuationCalledTwice;
use App\Bus\Exceptions\MiddlewareSkippedCommand;
use App\Bus\Exceptions\MiddlewareSwallowedFailure;
use Closure;
use Throwable;

/**
 * One module middleware held to the bus's contract: it calls the next step once, replaces the command only with a copy
 * of the same class it may replace, always runs the command, never swallows a failure and returns the result unchanged.
 * A middleware that refuses by throwing is let through.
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

        if ($this->returnedDifferentReply($middlewareReply, $record)) {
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

    private function returnedDifferentReply(mixed $middlewareReply, \App\Bus\ContinuationRecord $record): bool
    {
        return $middlewareReply !== $record->continuationReply;
    }

    private function keepsSameCommand(\App\Bus\CommandCall $passed, \App\Bus\CommandCall $call): bool
    {
        return $passed->command() === $call->command();
    }

    private function changesCommandType(\App\Bus\CommandCall $passed, \App\Bus\CommandCall $call): bool
    {
        return $passed->name() !== $call->name();
    }

    private function wasCalled(\App\Bus\ContinuationRecord $record): bool
    {
        return (bool) ($record->wasCalled);
    }
}
