<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandEnd as CommandEndContract;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\Exceptions\DomainDisabled;
use App\Deprecated\Domains\Contracts\DomainAvailability;
use App\Deprecated\Domains\DependedDomainValidator;
use App\Deprecated\States\Engine\Enums\MiddlewareStage;
use App\Deprecated\Support\CommandRegistry;
use Closure;
use Illuminate\Contracts\Container\Container;
use App\Deprecated\Bus\CommandNesting;
use App\Deprecated\Bus\Publication;
use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\CommandOwner;
use App\Deprecated\Bus\MiddlewareStep;
use App\Deprecated\Bus\RegisteredMiddleware;
use App\Deprecated\Bus\CommandFrame;

/**
 * The one pipe on the bus's dispatcher: it builds the command's call, walks Core's steps and the module middleware in
 * their stages, marks each on the call's passed middleware, and hands the command to its end. The steps inside the transaction are
 * built afresh for each attempt.
 *
 * @deprecated
 */
final readonly class MiddlewareRunner
{
    public function __construct(
        private Container $container,
        private DomainAvailability $availability,
        private CommandRegistry $registry,
        private CurrentActor $actors,
        private CommandNesting $nesting,
        private Publication $publication,
        private CommandEndContract $end,
        private DependedDomainValidator $dependedDomains,
    ) {}

    /**
     * @param  Command<mixed>  $command
     * @param  Closure(Command<mixed>): mixed  $next  Laravel's continuation, which calls the handler
     */
    public function handle(Command $command, Closure $next): mixed
    {
        try {
            return $this->nesting->within($command::class, fn () => $this->dispatchThroughSteps($command, $next));
        } finally {

            if ($this->nesting->isEmpty()) {
                $this->publication->release();
            }
        }
    }

    private function beforeTransaction(string $name, CommandCall $call, Closure $next): mixed
    {
        return $this->through($this->module($name, MiddlewareStage::BeforeTransaction), $call, $next);
    }

    private function finish(CommandCall $call, Closure $next): mixed
    {
        return $this->end->finish($call, $next);
    }

    /**
     * Whether the owner's commands and middleware run now; Core's always do. Asked of the current request's
     * availability.
     */
    private function isAvailable(string $owner): bool
    {
        return $owner === CommandOwner::CORE || $this->availability->isEnabled($owner);
    }

    /**
     * Runs the call through the steps in order and then the last continuation; a middleware is marked on the call's
     * passed middleware before it runs, a closure of the frame is not.
     *
     * @param  list<CommandMiddleware|MiddlewareStep|Closure(CommandCall, Closure): mixed>  $steps
     * @param  Closure(CommandCall): mixed  $last
     */
    private function through(array $steps, CommandCall $call, Closure $last): mixed
    {
        $stepsLastFirst = array_reverse($steps);

        $chain = array_reduce(
            $stepsLastFirst,
            $this->wrappedStep(...),
            $last,
        );

        return $chain($call);
    }

    /**
     * @param  Closure(CommandCall): mixed  $next
     */
    private function runStep(CommandMiddleware|MiddlewareStep|Closure $step, CommandCall $call, Closure $next): mixed
    {
        return match (true) {
            $step instanceof Closure => $step($call, $next),
            $step instanceof MiddlewareStep => $step->handle($call->passedThrough($step->middlewareClass()), $next),
            default => $step->handle($call->passedThrough($step::class), $next),
        };
    }

    /**
     * @param  list<class-string<CommandMiddleware>>  $classes
     * @return list<CommandMiddleware>
     */
    private function core(array $classes): array
    {
        return array_map(fn (string $class) => $this->container->make($class), $classes);
    }

    /**
     * The module middleware of the stage, built only now and only for owners that are available; Core's always runs.
     *
     * @return list<MiddlewareStep>
     */
    private function module(string $command, MiddlewareStage $stage): array
    {
        $middleware = $this->registry->middlewareFor($command);

        $middlewareRegistrations = array_filter(
            $middleware,
            fn (RegisteredMiddleware $entry) => $entry->runsIn($stage) && $this->isAvailable($entry->owner),
        );

        $steps = array_map(fn (RegisteredMiddleware $entry) => $this->stepOf($entry), $middlewareRegistrations);

        return array_values($steps);
    }

    private function stepOf(RegisteredMiddleware $entry): MiddlewareStep
    {
        return new MiddlewareStep($this->container->make($entry->middlewareClass()), $entry);
    }

    /**
     * Runs the command on when its owner is switched on; a switched-off owner refuses it, and a handler marked
     * #[DependsOn] a domain that is off or not installed is skipped with no result.
     */
    private function ifAvailable(string $owner, string $name, CommandCall $current, Closure $next): mixed
    {
        if (! $this->isAvailable($owner)) {
            throw DomainDisabled::for($owner, $name);
        }

        $handler = $this->registry->handlerOf($name);

        if (! $this->dependedDomains->isRunnable($handler)) {
            return null;
        }

        return $next($current);
    }

    private function wrappedStep(Closure $next, CommandMiddleware|MiddlewareStep|Closure $step): mixed
    {
        return fn (CommandCall $current) => $this->runStep($step, $current, $next);
    }

    /**
     * @param  Command<mixed>  $command
     * @param  Closure(Command<mixed>): mixed  $next
     */
    private function dispatchThroughSteps(Command $command, Closure $next): mixed
    {
        $name = $command::class;
        $owner = $this->registry->ownerOf($name);

        $readsOneSnapshot = $this->registry->needsSnapshot($name);

        $call = CommandCall::of(
            $command,
            $owner,
            $readsOneSnapshot,
            $this->actors->hasActor() ? $this->actors->actor() : null,
        );

        $steps = [
            ...$this->core(CommandFrame::FIRST),
            fn (CommandCall $current, Closure $next) => $this->ifAvailable($owner, $name, $current, $next),
            fn (CommandCall $current, Closure $next) => $this->beforeTransaction($name, $current, $next),
            $this->container->make(CommandFrame::TRANSACTION),
            fn (CommandCall $current, Closure $handler) => $this->insideTransaction($name, $current, $handler),
        ];

        return $this->through(
            $steps,
            $call,
            fn (CommandCall $current) => $this->finish($current, $next),
        );
    }

    /**
     * The command run through Core's and the modules' middleware that belongs inside its transaction.
     *
     * @param  class-string  $name
     */
    private function insideTransaction(string $name, CommandCall $current, Closure $handler): mixed
    {
        $steps = [
            ...$this->core(CommandFrame::INSIDE),
            ...$this->module($name, MiddlewareStage::InsideTransaction),
        ];

        return $this->through($steps, $current, $handler);
    }
}
