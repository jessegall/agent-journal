<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\AdvisoryLock;
use App\Bus\Routines\RoutineLock;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerSummary;
use App\Drivers\AgentContainerLabel;
use App\Drivers\Enums\PruneTrigger;
use App\Drivers\Routines\PruneOwner;
use App\Drivers\Routines\PruneSessionOwnership;
use App\Drivers\Routines\RoutineContainerOwnership;
use App\Sessions\SessionDriverLock;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Closure;
use PhpOption\Option;

final readonly class HandlePruneContainerCandidate
{
    public function __construct(
        private DockerApi $docker,
        private SessionDriverLock $locks,
        private AdvisoryLock $requests,
        private ContainerOwnership $ownership,
        private RoutineContainerOwnership $routineOwnership,
        private HandleVerifyDockerDaemon $verify,
        private RemoveVerifiedContainer $remover,
    ) {}

    public function run(PruneContainerCandidate $request): void
    {
        $candidate = $request->container;
        $sessionId = $candidate->labels[AgentContainerLabel::SESSION_LABEL] ?? null;

        if ($this->isNotOldSessionContainer($sessionId, $candidate, $request)) {
            return;
        }

        if ($this->routineOwnership->claims($candidate)) {
            $this->checkRoutineCandidate($request, $sessionId);

            return;
        }

        $this->checkUnmarkedCandidate($request, $sessionId);
    }

    private function checkRoutineCandidate(PruneContainerCandidate $request, string $sessionId): void
    {
        $candidate = $request->container;

        if ($this->isVerifiedLocalCandidate($request, $candidate)) {
            $this->checkRoutine($candidate, $sessionId);
        }
    }

    private function checkUnmarkedCandidate(PruneContainerCandidate $request, string $sessionId): void
    {
        $candidate = $request->container;

        if ($this->ownership->hasScope($candidate->labels)) {
            if ($this->hasVerifiedDaemon($request)) {
                $this->checkOwned($candidate, $sessionId);
            }

            return;
        }

        $isLocal = $this->ownership->hasLocalInstallation($candidate->labels);

        if ($this->isForeignPeriodicCandidate($request, $isLocal)) {
            $this->removeUnderSessionLock(
                $candidate,
                $sessionId,
                fn (ContainerInspection $found) => $this->canRemoveLeftBehind($found, $sessionId),
            );
        }
    }

    private function checkRoutine(ContainerSummary $candidate, string $sessionId): void
    {
        $runId = $this->routineOwnership->runIdOf($candidate);

        if ($runId === null) {
            return;
        }

        $key = RoutineLock::key($runId);
        $this->requests->runIfFree($key, fn () => $this->removeOwned($candidate, $sessionId, $runId));
    }

    private function checkOwned(ContainerSummary $candidate, string $sessionId): void
    {
        $turnId = $candidate->labels[AgentContainerLabel::TURN_LABEL] ?? null;

        if ($turnId === null) {
            $this->removeOwned($candidate, $sessionId);

            return;
        }

        $name = "turn-dispatch:{$turnId}";
        $this->requests->runIfFree($name, fn () => $this->removeOwned($candidate, $sessionId));
    }

    private function removeOwned(ContainerSummary $candidate, string $sessionId, string|null $runId = null): void
    {
        $this->removeUnderSessionLock(
            $candidate,
            $sessionId,
            fn (ContainerInspection $found) => $this->canRemoveOwned($found, $sessionId, $runId),
        );
    }

    /**
     * @param  Closure(ContainerInspection): bool  $permitsRemoval
     */
    private function removeUnderSessionLock(
        ContainerSummary $candidate,
        string $sessionId,
        Closure $permitsRemoval,
    ): void {
        $this->locks->within($sessionId, fn () => $this->remove($candidate, $sessionId, $permitsRemoval));
    }

    /**
     * @param  Closure(ContainerInspection): bool  $permitsRemoval
     */
    private function remove(ContainerSummary $candidate, string $sessionId, Closure $permitsRemoval): void
    {
        $this->remover->remove($sessionId, function () use ($candidate, $permitsRemoval): ContainerInspection|null {
            $found = $this->inspect($candidate);

            if ($found === null) {
                return null;
            }

            $canRemove = $permitsRemoval($found);

            if (! $canRemove) {
                return null;
            }

            return $found;
        });
    }

    private function canRemoveOwned(ContainerInspection $found, string $sessionId, string|null $runId = null): bool
    {
        $labels = $found->config->labels;

        if ($this->cannotVerifyContainer($labels, $found)) {
            return false;
        }

        if ($runId !== null) {
            if (! $this->routineOwnership->permitsRemoval($found, $runId)) {
                return false;
            }
        } elseif (! $this->ownership->hasCreatorOperation($found)) {
            return false;
        }

        $reader = $this->reader($found, $sessionId);

        if ($found->hasLabel(AgentContainerLabel::WORK_LABEL, $sessionId)) {
            return ! $reader->hasLiveSession();
        }

        if ($this->hasContainerWork($found, $reader)) {
            return false;
        }

        $turnId = Option::fromValue($labels[AgentContainerLabel::TURN_LABEL] ?? null);
        $owner = $turnId->flatMap($reader->turnOf(...))->getOrElse(null);

        if ($owner === null) {
            return isset($labels[AgentContainerLabel::TURN_LABEL]);
        }

        return $owner->canReleaseUnclaimedContainerOf($sessionId);
    }

    private function reader(ContainerInspection $found, string $sessionId): PruneSessionOwnership
    {
        $turnId = $found->config->labels[AgentContainerLabel::TURN_LABEL] ?? null;
        $owner = new PruneOwner($sessionId, $found->id, $turnId);
        $context = ResolverContext::of(['command' => $owner]);

        return ResolverFactory::build(PruneSessionOwnership::class, $context);
    }

    private function canRemoveLeftBehind(ContainerInspection $found, string $sessionId): bool
    {
        if ($this->ownership->hasLocalInstallation($found->config->labels)) {
            return false;
        }

        return ! $this->reader($found, $sessionId)->hasLiveSession();
    }

    private function inspect(ContainerSummary $candidate): ContainerInspection|null
    {
        $found = $this->docker->findContainer($candidate->id);

        if ($this->hasNoMatchingCandidate($found, $candidate)) {
            return null;
        }

        return $found;
    }

    private static function isSameContainer(ContainerInspection $found, ContainerSummary $candidate): bool
    {
        $labelsMatch = array_all($candidate->labels, fn (string $value, string $key) => $found->hasLabel($key, $value));

        return $found->id === $candidate->id && $labelsMatch;
    }

    /** @phpstan-assert-if-false !=null $sessionId */
    private function isNotOldSessionContainer(
        string|null $sessionId,
        \App\Docker\Dtos\ContainerSummary $candidate,
        \App\Drivers\Routines\Actions\PruneContainerCandidate $request,
    ): bool
    {
        return $sessionId === null || $candidate->created > $request->cutoff;
    }

    private function isVerifiedLocalCandidate(
        \App\Drivers\Routines\Actions\PruneContainerCandidate $request,
        \App\Docker\Dtos\ContainerSummary $candidate,
    ): bool
    {
        return $request->hasVerifiedDaemon && $this->ownership->hasScope($candidate->labels);
    }

    private function hasVerifiedDaemon(\App\Drivers\Routines\Actions\PruneContainerCandidate $request): bool
    {
        return (bool) ($request->hasVerifiedDaemon);
    }

    private function isForeignPeriodicCandidate(
        \App\Drivers\Routines\Actions\PruneContainerCandidate $request,
        bool $isLocal,
    ): bool
    {
        return $request->trigger === PruneTrigger::Periodic && ! $isLocal;
    }

    /** @param  array<array-key, mixed>  $labels */
    private function cannotVerifyContainer(array $labels, \App\Docker\Dtos\ContainerInspection $found): bool
    {
        return ! $this->ownership->hasScope($labels) || ! $found->isAsStarted() || ! $this->verify->run();
    }

    private function hasContainerWork(
        \App\Docker\Dtos\ContainerInspection $found,
        \App\Drivers\Routines\PruneSessionOwnership $reader,
    ): bool
    {
        return ! $found->state->isCreatedOnly() || $reader->hasPendingDispatch() || $reader->hasBoundOwner();
    }

    /** @phpstan-assert-if-false !=null $found */
    private function hasNoMatchingCandidate(
        \App\Docker\Dtos\ContainerInspection|null $found,
        \App\Docker\Dtos\ContainerSummary $candidate,
    ): bool
    {
        return $found === null || ! self::isSameContainer($found, $candidate);
    }
}
