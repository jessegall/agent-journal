<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\OutsiderPlaces;

#[Handles(CreateInboxCommand::class)]
final readonly class CreateInboxHandler extends CommandHandler
{
    public function __construct(private OutsiderPlaces $places) {}

    /**
     * Creates the inbox with its members; refused with someone of another journal among them.
     *
     * @param  CreateInboxData  $data
     * @param  list<Actor>  $members
     * @param  CreateInboxCommand  $command
     * @return Inbox
     */
    public function handle(CreateInboxData $data, array $members, CreateInboxCommand $command): Inbox
    {
        $this->places->assertNoneOf($members);

        $inbox = Inbox::create($data, $command->ownerId->orElse(Option::fromValue($members[0]
            ?? null)->map(static fn (Actor $first): string => $first->actorId())));

        foreach ($members as $member) {
            $inbox->addMember($member);
        }

        return $inbox;
    }
}
