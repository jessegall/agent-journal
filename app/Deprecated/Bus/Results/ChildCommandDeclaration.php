<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Results;

use App\Deprecated\Access\Contracts\EngineTargetAccess;
use App\Deprecated\Actors\Contracts\ActorRunner;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\GuardedCommandBus;
use App\Deprecated\Bus\Dtos\ChildScope;
use App\Deprecated\Bus\Exceptions\DroppedResultOrigin;
use App\Deprecated\Sessions\Contracts\AgentCallContext;
use App\Deprecated\States\Engine\Enums\CommandOriginStatus;
use Closure;
use App\Deprecated\Bus\Results\ChildCommand;

/**
 * Declares a producer's child commands: each captures the scopes in place now and runs later through the full bus as
 * the producer's actor, or under its origin's check.
 *
 * @deprecated
 */
final readonly class ChildCommandDeclaration
{
    public function __construct(
        private CurrentActor $actors,
        private ActorRunner $runner,
        private AgentCallContext $session,
        private EngineTargetAccess $engine,
        private CommandBus $bus,
        private GuardedCommandBus $guarded,
    ) {}

    /**
     * The producer's child, run as the producer's actor.
     *
     * @param  Command<mixed>  $command
     */
    public function declare(Command $command): ChildCommand
    {
        return new ChildCommand($command, $this->scopeNow(), $this->bus->run(...), $this);
    }

    /**
     * The producer's child run only while its origin stays eligible under the child's locks; a dropped origin throws.
     *
     * @param  Command<mixed>  $command
     * @param  Closure(): CommandOriginStatus  $validation
     */
    public function declareGuarded(Command $command, Closure $validation): ChildCommand
    {
        return new ChildCommand(
            $command,
            $this->scopeNow(),
            fn (Command $child): mixed => $this->guardedValue($child, $validation),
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
        return $this->session->within($scope->session, $work);
    }

    private function scopeNow(): ChildScope
    {
        $actor = $this->actors->actor();

        $authority = $this->actors->authority();
        $session = $this->session->context();
        $engineFrame = $this->engine->frameGrantFor($actor);

        return new ChildScope($actor, $authority, $session, $engineFrame);
    }

    /**
     * The child's result when its origin is still eligible; a dropped origin throws.
     *
     * @param  Command<mixed>  $child
     * @param  Closure(): CommandOriginStatus  $validation
     */
    private function guardedValue(Command $child, Closure $validation): mixed
    {
        $reply = $this->guarded->guardedReply($child, $validation);

        if ($reply->status !== CommandOriginStatus::Eligible) {
            throw DroppedResultOrigin::forStatus($reply->status);
        }

        return $reply->value;
    }
}
