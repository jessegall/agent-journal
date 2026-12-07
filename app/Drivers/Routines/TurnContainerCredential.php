<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerAddress;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Drivers\Routines\Data\TurnInput;
use App\Sessions\Models\SessionToken;
use App\Sessions\Models\SessionTurn;
use App\Sessions\TurnTokenFactory;

final readonly class TurnContainerCredential
{
    public function __construct(private TurnTokenFactory $tokens, private TurnContainerPreparation $preparation) {}

    public function turn(StoredContainerStart $start): TurnInput
    {
        $credential = $start->credential;

        if ($this->hasNoTurnCredential($credential)) {
            throw RoutineActionFailed::withCode('credential_unavailable');
        }

        return TurnInput::from(['turnId' => $credential->generation, 'sessionId' => $credential->owner]);
    }

    public function resolve(StoredContainerStart $specification, TurnInput $input): ContainerStart
    {
        $records = $this->preparation->read($input);
        $changed = RoutineActionFailed::withCode('container_plan_changed');
        $turn = $records->turnOf($input->turnId)->getOrThrow($changed);
        $session = $records->session()->getOrThrow($changed);
        $start = $this->matchingStart($specification, $session, $turn);
        $token = $this->authorizedToken($input);

        return $start->withEnvironmentEntry('JOURNAL_URL', AgentContainerAddress::JOURNAL_URL)
            ->withEnvironmentEntry('JOURNAL_TOKEN', $token);
    }

    private function matchingStart(
        StoredContainerStart $specification,
        AgentSession $session,
        SessionTurn $turn,
    ): ContainerStart {
        $start = $specification->transport();
        $digest = $start->digest();
        $current = $this->preparation->start($session, $turn);

        if ($this->hasChangedContainerStart($turn, $digest, $current)) {
            throw RoutineActionFailed::withCode('container_plan_changed');
        }

        return $start;
    }

    public function assertAuthorized(TurnInput $input): void
    {
        $this->authorizedToken($input);
    }

    private function authorizedToken(TurnInput $input): string
    {
        $records = $this->preparation->read($input);
        $missing = RoutineActionFailed::withCode('credential_unavailable');
        $turn = $records->turnOf($input->turnId)->getOrThrow($missing);
        $session = $records->session()->getOrThrow($missing);
        $credential = $session->sessionToken;

        if ($this->hasNoLiveCredential($session, $turn, $credential)) {
            throw $missing;
        }

        $token = $this->tokens->make($turn);

        if (! $this->hasMatchingToken($credential, $token)) {
            throw $missing;
        }

        return $token;
    }

    /** @phpstan-assert-if-false !=null $credential */
    private function hasNoTurnCredential(\App\Drivers\Routines\Data\ContainerCredential|null $credential = null): bool
    {
        return $credential === null || $credential->purpose !== TurnContainerPreparation::TOKEN_PURPOSE;
    }

    private function hasChangedContainerStart(
        \App\Sessions\Models\SessionTurn $turn,
        string $digest,
        \App\Docker\Dtos\ContainerStart $current,
    ): bool
    {
        return $turn->container_id !== null || $turn->container_start_digest !== $digest || $current->digest() !== $digest;
    }

    /** @phpstan-assert-if-false !=null $credential */
    private function hasNoLiveCredential(
        \App\Agents\Models\AgentSession $session,
        \App\Sessions\Models\SessionTurn $turn,
        \App\Sessions\Models\SessionToken|null $credential = null,
    ): bool
    {
        return ! $session->isTakingTurns() || $turn->session_id !== $session->id || $credential === null
            || $credential->isRevoked();
    }

    private function hasMatchingToken(\App\Sessions\Models\SessionToken $credential, string $token): bool
    {
        return (bool) (hash_equals($credential->token_hash, SessionToken::digestOf($token)));
    }
}
