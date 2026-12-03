<?php

declare(strict_types=1);

namespace App\States\Engine\Engine;

use App\Access\Contracts\CleanupAdmission;
use App\Access\Contracts\EngineGrant;
use App\Access\Contracts\EngineTargetAccess;
use App\Access\Data\FrameGrant;
use App\Actors\Contracts\Actor;
use App\Actors\SystemActor;
use App\Projects\CurrentProject;
use App\States\Data\StackTarget;
use App\States\Engine\Exceptions\EngineAccessRefused;
use App\Support\ActorReference;
use Closure;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\States\Engine\CleanupGrant;
use App\States\Engine\NoEngineGrant;

/**
 * What the engine may address in this operation, one grant at a time: a frame's target or a listener's declared
 * maintenance capability. It starts with no grant, so everything is refused until the engine grants something.
 */
final class EngineAccess implements CleanupAdmission, EngineTargetAccess
{
    private EngineGrant|FrameGrant $grant;

    public function __construct(private readonly CurrentProject $projects)
    {
        $this->grant = new NoEngineGrant();
    }

    public function grantFrame(StackTarget $target, string $frameId): void
    {
        $this->grant = new FrameGrant($target, $frameId);
    }

    public function grantCleanup(string $capability): void
    {
        $this->grant = new CleanupGrant($capability);
    }

    public function frameGrantFor(Actor $actor): Option
    {
        if (! $this->grant instanceof FrameGrant) {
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
        if (! $this->grant->allowsTarget($target) && ! $this->allowsCleanup($capability)) {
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
    private function withinGrant(EngineGrant|FrameGrant $grant, Closure $work): mixed
    {
        $before = $this->grant;
        $this->grant = $grant;

        try {
            return $work();
        } finally {
            $this->grant = $before;
        }
    }
}
