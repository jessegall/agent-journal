<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\AdvisoryLock;
use App\Bus\Routines\RoutineLock;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerSummary;
use App\Drivers\AgentContainerService;
use App\Drivers\Enums\PruneTrigger;
use App\Drivers\Routines\PruneOwner;
use App\Drivers\Routines\PruneSessionOwnership;
use App\Drivers\Routines\RoutineContainerOwnership;
use App\Sessions\SessionDriverLock;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Closure;

final readonly class HandlePruneContainerCandidate
{
    public function __construct(
        private DockerApi $docker,
        private SessionDriverLock $locks,
        private AdvisoryLock $requests,
        private ContainerOwnership $ownership,
        private RoutineContainerOwnership $routineOwnership,
        private HandleVerifyDockerDaemon $verify,
    ) {}

    public function run(PruneContainerCandidate $request): void
    {
        $candidate = $request->container;
        $sessionId = $candidate->labels[AgentContainerService::SESSION_LABEL] ?? null;

        if ($sessionId === null || $candidate->created > $request->cutoff) {
            return;
        }

        if ($this->routineOwnership->claims($candidate)) {
            $this->checkRoutineCandidate($request, $sessionId);

            return;
        }

        $this->checkLegacyCandidate($request, $sessionId);
    }

    private function checkRoutineCandidate(PruneContainerCandidate $request, string $sessionId): void
    {
        $candidate = $request->container;

        if ($request->hasVerifiedDaemon && $this->ownership->hasScope($candidate->labels)) {
            $this->checkRoutine($candidate, $sessionId);
        }
    }

    private function checkLegacyCandidate(PruneContainerCandidate $request, string $sessionId): void
    {
        $candidate = $request->container;

        if ($this->ownership->hasScope($candidate->labels)) {
            if ($request->hasVerifiedDaemon) {
                $this->checkOwned($candidate, $sessionId);
            }

            return;
        }

        $isLocal = $this->ownership->hasLocalInstallation($candidate->labels);

        if ($request->trigger === PruneTrigger::Periodic && ! $isLocal) {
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
        $turnId = $candidate->labels[AgentContainerService::TURN_LABEL] ?? null;

        if ($turnId === null) {
            $this->removeOwned($candidate, $sessionId, null);

            return;
        }

        $name = "turn-dispatch:{$turnId}";
        $this->requests->runIfFree($name, fn () => $this->removeOwned($candidate, $sessionId, null));
    }

    private function removeOwned(ContainerSummary $candidate, string $sessionId, string|null $runId): void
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
        $found = $this->inspect($candidate);

        if ($found === null || ! $permitsRemoval($found)) {
            return;
        }

        if ($found->isRunning()) {
            $this->docker->stopContainer($found->id);
        }

        $final = $this->inspect($candidate);

        if ($final === null || $final->isRunning() || ! $permitsRemoval($final)) {
            return;
        }

        $this->locks->assertHeld($sessionId);
        $this->docker->removeStopped($final->id);
    }

    private function canRemoveOwned(ContainerInspection $found, string $sessionId, string|null $runId): bool
    {
        $labels = $found->config->labels;

        if (! $this->ownership->hasScope($labels) || ! $found->isAsStarted() || ! $this->verify->run()) {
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

        if ($found->hasLabel(AgentContainerService::WORK_LABEL, $sessionId)) {
            return ! $reader->hasLiveSession();
        }

        if (! $found->state->isCreatedOnly() || $reader->hasPendingDispatch() || $reader->hasBoundOwner()) {
            return false;
        }

        $owner = $reader->turn()->getOrElse(null);

        if ($owner === null) {
            return isset($labels[AgentContainerService::TURN_LABEL]);
        }

        return $owner->canReleaseUnclaimedContainerOf($sessionId);
    }

    private function reader(ContainerInspection $found, string $sessionId): PruneSessionOwnership
    {
        $turnId = $found->config->labels[AgentContainerService::TURN_LABEL] ?? null;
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

        if ($found === null || ! self::isSameContainer($found, $candidate)) {
            return null;
        }

        return $found;
    }

    private static function isSameContainer(ContainerInspection $found, ContainerSummary $candidate): bool
    {
        $labelsMatch = array_all($candidate->labels, fn (string $value, string $key) => $found->hasLabel($key, $value));

        return $found->id === $candidate->id && $labelsMatch;
    }
}
