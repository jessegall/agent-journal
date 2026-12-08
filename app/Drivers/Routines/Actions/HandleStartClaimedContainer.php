<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Agents\Commands\ClaimContainerStart\ClaimContainerStartCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Exceptions\RoutineReceiptUncertain;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\AgentContainerLabel;
use App\Drivers\Routines\Actions\Data\StartClaimedContainer;
use App\Drivers\Routines\Concerns\HoldsExportStartLock;
use App\Drivers\Routines\TurnContainerCredential;
use App\Drivers\Routines\TurnContainerPreparation;
use App\Drivers\Routines\TurnStartCommandBus;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use App\Support\Files\Contracts\FileService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Throwable;

final readonly class HandleStartClaimedContainer
{
    use HoldsExportStartLock;

    public function __construct(
        private DockerApi $docker,
        private SessionDriverLock $locks,
        private TurnContainerPreparation $preparation,
        private TurnStartCommandBus $commands,
        private FileService $files,
        private ContainerOwnership $ownership,
        private TurnContainerCredential $credentials,
    ) {}

    public function run(StartClaimedContainer $action, ActionIdentity $identity): ActionResult
    {
        $started = $this->locks->within(
            $action->turn->sessionId,
            fn () => $this->startWithExports($action, $identity),
        );

        return ActionResult::returned($started);
    }

    private function startWithExports(StartClaimedContainer $action, ActionIdentity $identity): bool
    {
        try {
            return $this->withExportLock(fn () => $this->start($action, $identity));
        } catch (ProjectFolderRefused $refusal) {
            throw RoutineActionFailed::withCode('container_mounts_changed', $refusal);
        }
    }

    private function start(StartClaimedContainer $action, ActionIdentity $identity): bool
    {
        $claim = new ClaimContainerStartCommand($action->turn->sessionId, $action->turn->turnId, $action->container->id);

        if (! $this->commands->claimSend($claim, $identity)) {
            return false;
        }

        if (! $this->canSend($action)) {
            return false;
        }

        $this->credentials->assertAuthorized($action->turn);
        $this->locks->assertHeld($action->turn->sessionId);

        try {
            $this->docker->startContainer($action->container->id);
        } catch (RequestException|ConnectionException $failure) {
            $this->assertStarted($action, $identity, $failure);
        }

        return true;
    }

    private function assertStarted(
        StartClaimedContainer $action,
        ActionIdentity $identity,
        Throwable $failure,
    ): void {
        $reported = $this->docker->findContainer($action->container->id);
        $digest = $action->container->digest();

        if ($this->hasNoStartedMatch($reported, $action, $digest)) {
            throw RoutineReceiptUncertain::forAction($identity, $failure);
        }
    }

    private function canSend(StartClaimedContainer $action): bool
    {
        $records = $this->preparation->read($action->turn);
        $turn = $records->turnOf($action->turn->turnId)->getOrElse(null);
        $session = $records->session()->getOrElse(null);

        if ($this->hasNoStartableTurn($session, $turn, $action)) {
            return false;
        }

        $current = $this->preparation->start($session, $turn);
        $digest = $current->digest();

        if ($this->hasUnverifiedStart($turn, $digest)) {
            return false;
        }

        $reported = $this->docker->findContainer($action->container->id);

        return $reported !== null && $reported->state->isCreatedOnly() && $this->matches($reported, $action, $digest);
    }

    private function matches(ContainerInspection $found, StartClaimedContainer $action, string $digest): bool
    {
        $sameContainer = $found->id === $action->container->id
            && $found->hasLabel(AgentContainerLabel::TURN_LABEL, $action->turn->turnId)
            && $found->hasLabel(AgentContainerLabel::SESSION_LABEL, $action->turn->sessionId);

        return $sameContainer && $found->matchesStart($digest)
            && $this->ownership->hasScope($found->config->labels);
    }

    /** @phpstan-assert-if-false !=null $reported */
    private function hasNoStartedMatch(
        ContainerInspection|null $reported,
        StartClaimedContainer $action,
        string $digest,
    ): bool {
        return $reported === null || ! $this->matches($reported, $action, $digest) || $reported->state->isCreatedOnly();
    }

    /**
     * @phpstan-assert-if-false !=null $session
     * @phpstan-assert-if-false !=null $turn
     */
    private function hasNoStartableTurn(
        AgentSession|null $session,
        SessionTurn|null $turn,
        StartClaimedContainer $action,
    ): bool {
        return $session === null || ! $session->isTakingTurns() || $turn === null
            || ! $turn->canStartBoundContainer($action->container->id);
    }

    private function hasUnverifiedStart(SessionTurn $turn, string $digest): bool
    {
        return $turn->container_start_digest !== $digest || ! $this->ownership->isVerified();
    }
}
