<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\NewInboxOwner;
use Domain\Core\Inboxes\Support\OutsiderPlaces;
use Domain\Core\Inboxes\Support\WriterWork;

#[Handles(CreateInboxCommand::class)]
final readonly class CreateInboxHandler extends CommandHandler
{
    public function __construct(
        private OutsiderPlaces $places,
        private NewInboxOwner $owners,
        private WriterWork $work,
    ) {}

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

        $ownerId = $command->ownerId->isDefined()
            ? $command->ownerId
            : $this->owners->among($command->memberIds);

        return Inbox::create($data, $members, $this->work->subjects(), $ownerId);
    }
}
