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

        if ($credential === null || $credential->purpose !== TurnContainerPreparation::TOKEN_PURPOSE) {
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

        if ($turn->container_id !== null || $turn->container_start_digest !== $digest || $current->digest() !== $digest) {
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

        if (! $session->isTakingTurns() || $turn->session_id !== $session->id || $credential === null
            || $credential->isRevoked()) {
            throw $missing;
        }

        $token = $this->tokens->make($turn);

        if (! hash_equals($credential->token_hash, SessionToken::digestOf($token))) {
            throw $missing;
        }

        return $token;
    }
}
