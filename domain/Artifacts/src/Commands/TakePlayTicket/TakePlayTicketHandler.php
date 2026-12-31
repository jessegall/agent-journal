<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\TakePlayTicket;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Dto\PlayEntry;
use Domain\Artifacts\Enums\PlayTicketType;
use Domain\Artifacts\Models\ArtifactPlayTicket;

#[Handles(TakePlayTicketCommand::class)]
final readonly class TakePlayTicketHandler extends CommandHandler
{
    /**
     * Takes the one-time code, and gives the door's page the one-time code of its frame; none when it may not open anything.
     *
     * @param  TakePlayTicketCommand  $command
     * @return Option<PlayEntry>
     */
    public function handle(TakePlayTicketCommand $command): Option
    {
        return ArtifactPlayTicket::take($command->ticket, $command->type, $command->origin, $command->doorOrigin)
            ->map(static fn (ArtifactPlayTicket $ticket): PlayEntry => $ticket->type === PlayTicketType::Frame
                ? new PlayEntry($ticket->playing_id, $ticket->journal_origin)
                : new PlayEntry($ticket->playing_id, $ticket->journal_origin, new Some(ArtifactPlayTicket::issue(
                    $ticket->playing_id,
                    PlayTicketType::Frame,
                    $ticket->journal_origin,
                    $ticket->door_origin,
                ))));
    }
}
