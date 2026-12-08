<?php

declare(strict_types=1);

namespace App\Bus\Results;

use App\Access\Contracts\EngineTargetAccess;
use App\Actors\Contracts\ActorRunner;
use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\CommandEntrance;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\GuardedCommandBus;
use App\Bus\Dtos\ChildScope;
use App\Bus\Dtos\TrustedChild;
use App\Bus\Enums\CommandEntry;
use App\Bus\Exceptions\DroppedResultOrigin;
use App\Bus\JournalCommandDispatcher;
use App\Bus\TrustedChildren;
use App\Sessions\Contracts\AgentCallContext;
use App\States\Engine\Enums\CommandOriginStatus;
use App\Support\CommandRegistry;
use Closure;

/**
 * Declares a producer's child commands: each captures the scopes in place now and runs later through the full bus,
 * under its origin's check, from its audited trusted entry, or from the ambient entry.
 */
final readonly class ChildCommandDeclaration
{
    public function __construct(
        private CurrentActor $actors,
        private ActorRunner $runner,
        private AgentCallContext $session,
        private EngineTargetAccess $engine,
        private CommandEntrance $entrance,
        private CommandBus $bus,
        private GuardedCommandBus $guarded,
        private JournalCommandDispatcher $journal,
        private TrustedChildren $trusted,
        private CommandRegistry $commands,
    ) {}

    /**
     * The producer's child, run from its audited trusted edge when the pair has one, otherwise as the producer's actor.
     *
     * @param  Command<mixed>  $command
     */
    public function declare(string $builder, Command $command): ChildCommand
    {
        $trusted = $this->trusted->of($builder, $command::class);
        $scope = $this->scopeNow();
        $dispatch = $this->dispatchFor($command, $scope, $trusted);

        return new ChildCommand($command, $scope, $dispatch, $this);
    }

    /**
     * @param  Command<mixed>  $command
     * @return Closure(Command<mixed>): mixed
     */
    private function dispatchFor(Command $command, ChildScope $scope, TrustedChild|null $trusted = null): Closure
    {
        if ($trusted !== null) {
            return fn (Command $child) => $this->journal->runTrustedChild($child, $trusted);
        }

        if ($this->canUseRunContext($command, $scope)) {
            return $this->journal->run(...);
        }

        return $this->bus->run(...);
    }

    /** @param Command<mixed> $command */
    private function canUseRunContext(Command $command, ChildScope $scope): bool
    {
        return $scope->actor->isJournal()
            && $this->commands->runContextOf($command::class)
                ->filter(fn (CommandEntryAttribute $context) => $this->canEnter($command, $context))
                ->isDefined();
    }

    /**
     * Whether the child may run through its own entry here: an open entry, and an application command inside
     * cleanup only when nobody but the journal could ask for it, as a child command without #[Authorize].
     *
     * @param  Command<mixed>  $command
     */
    private function canEnter(Command $command, CommandEntryAttribute $context): bool
    {
        $isApplicationInCleanup = $context->entry === CommandEntry::Application
            && $this->entrance->current() === CommandEntry::EngineCleanup;

        $isChildOnly = $this->commands->authorizeOf($command::class) === null;

        $isAdmitted = $this->entrance->admits($context->entry) && ! $isApplicationInCleanup;

        return $isAdmitted || ($isApplicationInCleanup && $isChildOnly);
    }

    /**
     * The producer's child run only while its origin stays eligible under the child's locks; a dropped origin throws.
     *
     * @param  Command<mixed>  $command
     * @param  Closure(): CommandOriginStatus  $check
     */
    public function declareGuarded(Command $command, Closure $check): ChildCommand
    {
        return new ChildCommand(
            $command,
            $this->scopeNow(),
            fn (Command $child): mixed => $this->guardedValue($child, $check),
            $this,
        );
    }

    /**
     * Runs the work under the scopes the child was declared under and leaves each of them after, also on failure.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(ChildScope $scope, Closure $work): mixed
    {
        if ($scope->engineFrame->isEmpty()) {
            return $this->entered($scope, $work);
        }

        $frame = $scope->engineFrame->get();

        return $this->engine->withinFrameGrant($frame, fn (): mixed => $this->entered($scope, $work));
    }

    /**
     * The work run as the child's actor and authority, inside its session.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function entered(ChildScope $scope, Closure $work): mixed
    {
        return $this->runner->within($scope->actor, $scope->authority, fn (): mixed => $this->inSession($scope, $work));
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function inSession(ChildScope $scope, Closure $work): mixed
    {
        return $this->session->within($scope->session, fn (): mixed => $this->throughEntry($scope, $work));
    }

    /**
     * The work run through the child's entry, or as it is when the child has none.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function throughEntry(ChildScope $scope, Closure $work): mixed
    {
        if ($scope->entry->isEmpty()) {
            return $work();
        }

        return $this->entrance->through($scope->entry->get(), $work);
    }

    private function scopeNow(): ChildScope
    {
        $actor = $this->actors->actor();

        $authority = $this->actors->authority();
        $session = $this->session->context();
        $engineFrame = $this->engine->frameGrantFor($actor);

        return new ChildScope(
            $actor,
            $authority,
            $session,
            $engineFrame,
            $this->entrance->opened(),
        );
    }

    /**
     * The child's result when its origin is still eligible; a dropped origin throws.
     *
     * @param  Command<mixed>  $child
     * @param  Closure(): CommandOriginStatus  $check
     */
    private function guardedValue(Command $child, Closure $check): mixed
    {
        $reply = $this->guarded->guardedReply($child, $check);

        if ($reply->status !== CommandOriginStatus::Eligible) {
            throw DroppedResultOrigin::forStatus($reply->status);
        }

        return $reply->value;
    }
}
