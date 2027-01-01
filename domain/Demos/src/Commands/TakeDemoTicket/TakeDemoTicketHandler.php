<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\TakeDemoTicket;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Demos\Models\DemoTicket;
use Domain\Demos\Support\DemoDoor;
use Domain\Demos\Support\DemoGrant;
use Domain\Demos\Support\DemoGrants;

#[Handles(TakeDemoTicketCommand::class)]
final readonly class TakeDemoTicketHandler extends CommandHandler
{
    public function __construct(private DemoGrants $grants, private DemoDoor $door) {}

    /**
     * Spends the code and gives the secret of the cookie; none when the code opens nothing.
     *
     * @param  TakeDemoTicketCommand  $command
     * @return Option<string>
     */
    public function handle(TakeDemoTicketCommand $command): Option
    {
        return DemoTicket::take($command->ticket, $command->journalOrigin, $command->doorOrigin)
            ->filter(fn (DemoTicket $ticket): bool => $this->door->lets(
                $ticket->demo_id,
                $ticket->actor_id,
                $ticket->session_id,
            ))
            ->map(fn (DemoTicket $ticket): string => $this->grants->keep(new DemoGrant(
                $ticket->demo_id,
                $ticket->run_number,
                $ticket->actor_id,
                $ticket->session_id,
            )));
    }
}
