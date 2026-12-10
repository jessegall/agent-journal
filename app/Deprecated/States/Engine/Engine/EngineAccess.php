<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Engine;

use App\Deprecated\Access\Contracts\CleanupAdmission;
use App\Deprecated\Access\Contracts\EngineGrant;
use App\Deprecated\Access\Contracts\EngineTargetAccess;
use App\Deprecated\Access\Dtos\FrameGrant;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\SystemActor;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\CleanupGrant;
use App\Deprecated\States\Engine\Exceptions\EngineAccessRefused;
use App\Deprecated\States\Engine\NoEngineGrant;
use Closure;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What the engine may address in this operation, one grant at a time: a frame's target or a listener's declared
 * maintenance capability. It starts with no grant, so everything is refused until the engine grants something.
 *
 * @deprecated
 */
final class EngineAccess implements CleanupAdmission, EngineTargetAccess
{
    private EngineGrant|FrameGrant $grant;

    public function __construct(private readonly CurrentProject $projects)
    {
        $this->grant = new NoEngineGrant();
    }

    public function frameGrantFor(Actor $actor): Option
    {
        if (! $this->isFrameGrant()) {
            return None::create();
        }

        $owner = ActorReference::of(new SystemActor());

        if ($owner->isSameAs(ActorReference::of($actor))) {
            return new Some($this->grant);
        }

        return None::create();
    }

    public function withinFrameGrant(FrameGrant $grant, Closure $work): mixed
    {
        return $this->withinGrant($grant, fn () => $this->projects->forTarget($grant->target, $work));
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function withinCleanup(string $capability, Closure $work): mixed
    {
        return $this->withinGrant(new CleanupGrant($capability), $work);
    }

    public function clear(): void
    {
        $this->grant = new NoEngineGrant();
    }

    /**
     * Whether an engine pass holds a frame or maintenance grant now.
     */
    public function isGranted(): bool
    {
        return ! $this->grant instanceof NoEngineGrant;
    }

    /**
     * Refuses an engine that acts without a frame or maintenance grant.
     *
     * @throws EngineAccessRefused
     */
    public function assertGranted(): void
    {
        if (! $this->isGranted()) {
            throw EngineAccessRefused::ungranted();
        }
    }

    /**
     * @throws EngineAccessRefused
     */
    public function assertTargetGranted(StackTarget $target): void
    {
        if (! $this->grant->allowsTarget($target)) {
            throw EngineAccessRefused::forTarget($target, $this->grant->description());
        }
    }

    /**
     * Passes when the grant covers the target, or the maintenance capability that may address any target.
     *
     * @throws EngineAccessRefused
     */
    public function assertTargetOrCleanupGranted(StackTarget $target, string $capability): void
    {
        if ($this->hasNoTargetOrCleanupAccess($target, $capability)) {
            throw EngineAccessRefused::forTarget($target, $this->grant->description());
        }
    }

    public function allowsCleanup(string $capability): bool
    {
        return $this->grant instanceof EngineGrant && $this->grant->allowsCleanup($capability);
    }

    /**
     * @throws EngineAccessRefused
     */
    public function assertCleanupGranted(string $capability): void
    {
        if (! $this->allowsCleanup($capability)) {
            throw EngineAccessRefused::forCleanup($capability, $this->grant->description());
        }
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function withinGrant(EngineGrant|FrameGrant $grant, Closure $work): mixed
    {
        $before = $this->grant;
        $this->grant = $grant;

        try {
            return $work();
        } finally {
            $this->grant = $before;
        }
    }

    /** @phpstan-assert-if-true FrameGrant $this->grant */
    private function isFrameGrant(): bool
    {
        return $this->grant instanceof FrameGrant;
    }

    private function hasNoTargetOrCleanupAccess(StackTarget $target, string $capability): bool
    {
        return ! $this->grant->allowsTarget($target) && ! $this->allowsCleanup($capability);
    }
}
