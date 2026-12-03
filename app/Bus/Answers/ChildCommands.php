<?php

declare(strict_types=1);

namespace App\Bus\Answers;

use App\Access\Contracts\EngineTargetAccess;
use App\Actors\Contracts\ActorRunner;
use App\Actors\Contracts\CurrentActor;
use App\Bus\CommandEntrance;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\GuardedCommandBus;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Data\ChildScope;
use App\Bus\Exceptions\DroppedAnswerOrigin;
use App\Bus\TrustedChildren;
use App\Sessions\Contracts\AgentCallContext;
use App\States\Engine\Enums\CommandOriginStatus;
use Closure;

/**
 * Declares a producer's child commands: each captures the scopes in place now and runs later through the full bus,
 * under its origin's check, from its audited trusted entry, or from the ambient entry.
 */
final readonly class ChildCommands
{
    public function __construct(
        private CurrentActor $actors,
        private ActorRunner $runner,
        private AgentCallContext $session,
        private EngineTargetAccess $engine,
        private CommandEntrance $entrance,
        private CommandBus $bus,
        private GuardedCommandBus $guarded,
        private JournalCommands $journal,
        private TrustedChildren $trusted,
    ) {}

    /**
     * The producer's child, run from its audited trusted edge when the pair has one, otherwise as the producer's actor.
     *
     * @param  Command<mixed>  $command
     */
    public function declare(string $producer, Command $command): ChildCommand
    {
        $trusted = $this->trusted->of($producer, $command::class);

        $dispatch = $trusted === null
            ? fn (Command $child) => $this->bus->run($child)
            : fn (Command $child) => $this->journal->runAsJournal($trusted->entry, $trusted->reason, $child);

        return new ChildCommand($command, $this->scopeNow(), $dispatch, $this);
    }

    /**
     * The producer's child run only while its origin stays eligible under the child's locks; a dropped origin throws.
     *
     * @param  Command<mixed>  $command
     * @param  Closure(): CommandOriginStatus  $check
     */
    public function declareGuarded(Command $command, Closure $check): ChildCommand
    {
        $dispatch = function (Command $child) use ($check): mixed {
            $reply = $this->guarded->guardedReply($child, $check);

            if ($reply->status !== CommandOriginStatus::Eligible) {
                throw DroppedAnswerOrigin::forStatus($reply->status);
            }

            return $reply->value;
        };

        return new ChildCommand($command, $this->scopeNow(), $dispatch, $this);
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
        $throughEntry = fn (): mixed => $scope->entry->isEmpty()
            ? $work()
            : $this->entrance->through($scope->entry->get(), $work);

        $entered = fn () => $this->runner->within(
            $scope->actor,
            $scope->authority,
            fn () => $this->session->within($scope->session, $throughEntry),
        );

        if ($scope->engineFrame->isEmpty()) {
            return $entered();
        }

        return $this->engine->withinFrameGrant($scope->engineFrame->get(), $entered);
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
}
