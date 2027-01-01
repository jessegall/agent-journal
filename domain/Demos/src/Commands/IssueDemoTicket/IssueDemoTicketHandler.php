<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\IssueDemoTicket;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Exceptions\DemoRefused;
use Domain\Demos\Models\Demo;
use Domain\Demos\Models\DemoTicket;
use Domain\Demos\Support\DemoAddress;

#[Handles(IssueDemoTicketCommand::class)]
final readonly class IssueDemoTicketHandler extends CommandHandler
{
    /**
     * Gives a one-time code for the run that answers; refused when none does.
     */
    public function handle(IssueDemoTicketCommand $command, Demo $demo): string
    {
        throw_unless($demo->isAnswering(), DemoRefused::wrongState());

        return DemoTicket::issue(
            $demo->id,
            $demo->run_number,
            $command->authenticatedActorId,
            $command->sessionId,
            $command->journalOrigin,
            DemoAddress::originOf($demo->host_name),
        );
    }
}
