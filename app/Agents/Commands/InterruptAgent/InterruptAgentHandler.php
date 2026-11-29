<?php

declare(strict_types=1);

namespace App\Agents\Commands\InterruptAgent;

use App\Agents\DriverRequestLedger;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\PauseReason;
use App\Bus\Contracts\CommandHandler;
use App\Values\DriverReceipt;
use App\Values\DriverRequestPayload;

final readonly class InterruptAgentHandler implements CommandHandler
{
    public function __construct(private DriverRequestLedger $requests) {}

    public function handle(InterruptAgentCommand $command): DriverReceipt
    {
        $request = $this->requests->append(
            $command->target(),
            DriverOperation::Interrupt,
            $command->idempotencyKey,
            DriverRequestPayload::nothing(),
        );

        $this->requests->holdRuntime($command->target(), PauseReason::Interrupted);

        return $request->receipt;
    }
}
