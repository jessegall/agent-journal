<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Agents\DriverRequestLedger;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Values\DriverReceipt;
use App\Values\DriverRequestPayload;
use App\Values\StackTarget;

/**
 * Asks an agent's runtime to turn request: an open turn request is asked again, else a new turn request request is appended. It joins the
 * caller's transaction, so a turn request asked while sending a message is saved with the message or not at all.
 */
final readonly class AgentTurnRequests
{
    public function __construct(private DriverRequestLedger $requests) {}

    public function request(StackTarget $target, string $idempotencyKey): DriverReceipt
    {
        $open = $this->requests->openTurnRequest($target);

        if ($open !== null) {
            $open->claimTurnRequest($open->turn_requested + 1);

            return $open->receipt;
        }

        $turnRequest = $this->requests->append(
            $target,
            DriverOperation::RequestTurn,
            $idempotencyKey,
            DriverRequestPayload::nothing(),
        );

        $turnRequest->claimTurnRequest(1);

        return $turnRequest->receipt;
    }
}
