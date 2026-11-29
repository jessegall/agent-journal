<?php

declare(strict_types=1);

namespace App\Agents\Commands\RequestTurn;

use App\Bus\Contracts\CommandHandler;
use App\Sessions\AgentTurnRequests;
use App\Values\DriverReceipt;

final readonly class RequestTurnHandler implements CommandHandler
{
    public function __construct(private AgentTurnRequests $turnRequests) {}

    public function handle(RequestTurnCommand $command): DriverReceipt
    {
        return $this->turnRequests->request($command->target(), $command->idempotencyKey);
    }
}
