<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Bus\AdvisoryLock;
use App\Bus\Effects\SettleEffect;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerSummary;
use App\Drivers\Enums\PruneTrigger;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\SessionDriverLock;
use App\Support\Eloquent\JournalBuilder;
use Carbon\CarbonImmutable;
use Throwable;

final readonly class OrphanedContainerPruner
{
    private const int BATCH_SIZE = 50;

    public function __construct(
        private DockerApi $docker,
        private SessionDriverLock $locks,
        private AdvisoryLock $requests,
        private ContainerOwnership $ownership,
        private SettleEffect $diagnostics,
    ) {}

    public function scan(PruneTrigger $scan, CarbonImmutable $now): void
    {
        $containers = $this->docker->listContainers();
        $isVerified = $this->ownership->isVerified();
        $cutoff = $now->subHour()->getTimestamp();

        foreach (array_chunk($containers, self::BATCH_SIZE) as $batch) {
            foreach ($batch as $container) {
                try {
                    $this->check($container, $scan, $isVerified, $cutoff);
                } catch (Throwable $failure) {
                    $this->diagnostics->notify($failure);
                }
            }
        }
    }

    private function check(ContainerSummary $candidate, PruneTrigger $scan, bool $isVerified, int $cutoff): void
    {
        $sessionId = $candidate->labels[AgentContainerService::SESSION_LABEL] ?? null;

        if ($sessionId === null || $candidate->created > $cutoff) {
            return;
        }

        if ($this->ownership->hasScope($candidate->labels)) {
            if ($isVerified) {
                $this->checkOwned($candidate, $sessionId);
            }

            return;
        }

        if ($scan === PruneTrigger::Periodic && ! $this->ownership->hasLocalInstallation($candidate->labels)) {
            $this->locks->within($sessionId, fn () => $this->removeLeftBehind($candidate, $sessionId));
        }
    }

    private function checkOwned(ContainerSummary $candidate, string $sessionId): void
    {
        $turnId = $candidate->labels[AgentContainerService::TURN_LABEL] ?? null;

        if ($turnId === null) {
            $this->removeUnderSessionLock($candidate, $sessionId);

            return;
        }

        $name = "turn-dispatch:{$turnId}";
        $this->requests->runIfFree($name, fn () => $this->removeUnderSessionLock($candidate, $sessionId));
    }

    private function removeUnderSessionLock(ContainerSummary $candidate, string $sessionId): void
    {
        $this->locks->within($sessionId, fn () => $this->removeOwned($candidate, $sessionId));
    }

    private function removeOwned(ContainerSummary $candidate, string $sessionId): void
    {
        $found = $this->inspect($candidate);

        if ($found === null || ! $this->canRemoveOwned($found, $sessionId)) {
            return;
        }

        if ($found->isRunning()) {
            $this->docker->stopContainer($found->id);
        }

        $final = $this->inspect($candidate);

        if ($final === null || $final->isRunning() || ! $this->canRemoveOwned($final, $sessionId)) {
            return;
        }

        $this->locks->assertHeld($sessionId);
        $this->docker->removeStopped($final->id);
    }

    private function canRemoveOwned(ContainerInspection $found, string $sessionId): bool
    {
        $labels = $found->config->labels;

        if (! $this->ownership->hasScope($labels) || ! $this->ownership->hasCreatorOperation($found) || ! $found->isAsStarted()) {
            return false;
        }

        if ($found->hasLabel(AgentContainerService::WORK_LABEL, $sessionId)) {
            return ! $this->hasLiveSession($sessionId);
        }

        $turnId = $labels[AgentContainerService::TURN_LABEL] ?? null;

        if ($turnId === null || $this->hasPendingDispatch($turnId)) {
            return false;
        }

        $turn = SessionTurnResolver::withScope(fn (JournalBuilder $query) => $query->whereKey($turnId)->useWritePdo())
            ->optional()->resolve();

        if (! $found->state->isCreatedOnly() || $this->hasBoundOwner($found->id)) {
            return false;
        }

        if ($turn->isEmpty()) {
            return true;
        }

        $owner = $turn->get();

        return $owner->session_id === $sessionId && ! $owner->status->isLive() && $owner->start_claimed_at === null
            && $owner->container_id === null && $owner->prompt_accepted_at === null;
    }

    private function hasBoundOwner(string $containerId): bool
    {
        $turn = SessionTurnResolver::withScope(
            fn (JournalBuilder $query) => $query->where('container_id', $containerId)->useWritePdo(),
        )->optional()->resolve();

        return $turn->isDefined();
    }

    private function hasPendingDispatch(string $turnId): bool
    {
        $dispatch = TurnDispatchResolver::withScope(
            fn (JournalBuilder $query) => $query->whereKey($turnId)->useWritePdo(),
        )->optional()->resolve();

        return $dispatch->isDefined() && $dispatch->get()->due_at !== null;
    }

    private function hasLiveSession(string $sessionId): bool
    {
        $session = AgentSessionResolver::withScope(
            fn (JournalBuilder $query) => $query->whereKey($sessionId)->useWritePdo(),
        )->optional()->resolve();

        return $session->isDefined() && $session->get()->isActive();
    }

    private function removeLeftBehind(ContainerSummary $candidate, string $sessionId): void
    {
        if ($this->hasLiveSession($sessionId)) {
            return;
        }

        $found = $this->inspect($candidate);

        if ($found === null || $this->ownership->hasLocalInstallation($found->config->labels)) {
            return;
        }

        if ($found->isRunning()) {
            $this->docker->stopContainer($found->id);
        }

        $final = $this->inspect($candidate);

        if ($final !== null && ! $final->isRunning() && ! $this->ownership->hasLocalInstallation($final->config->labels)) {
            $this->locks->assertHeld($sessionId);
            $this->docker->removeStopped($final->id);
        }
    }

    private function inspect(ContainerSummary $candidate): ContainerInspection|null
    {
        $found = $this->docker->findContainer($candidate->id);

        if ($found === null || $found->id !== $candidate->id || ! self::carriesLabelsOf($found, $candidate)) {
            return null;
        }

        return $found;
    }

    private static function carriesLabelsOf(ContainerInspection $found, ContainerSummary $candidate): bool
    {
        return array_all($candidate->labels, fn (string $value, string $key) => $found->hasLabel($key, $value));
    }
}
