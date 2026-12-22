<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(CreateInboxCommand::class)]
final readonly class CreateInboxHandler extends CommandHandler
{
    /**
     * Creates the inbox with its members.
     *
     * @param  CreateInboxData  $data
     * @param  list<Actor>  $members
     * @param  CreateInboxCommand  $command
     * @return Inbox
     */
    public function handle(CreateInboxData $data, array $members, CreateInboxCommand $command): Inbox
    {
        $inbox = Inbox::create($data, $command->ownerId->orElse(Option::fromValue($members[0] ?? null)->map(static fn (Actor $first): string => $first->actorId())));

        foreach ($members as $member) {
            $inbox->addMember($member);
        }

        return $inbox;
    }
}
