<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateInbox;

use App\Engine\Actors\ActorUserReader;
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
    public function __construct(
        private OutsiderPlaces $places,
        private ActorUserReader $users,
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

        $inbox = Inbox::create($data, $command->ownerId->orElse($this->ownerAmong($command->memberIds)));

        foreach ($members as $member) {
            $inbox->addMember($member);
        }

        return $inbox;
    }

    /**
     * Who a new inbox belongs to: the first member, or the user it works for once that user takes part too. The user of
     * somebody else never gets one this way, as the agents in a chat may use the integrations of its owner.
     *
     * @param  list<string>  $memberIds
     * @return Option<string>
     */
    private function ownerAmong(array $memberIds): Option
    {
        $first = Option::fromValue($memberIds[0] ?? null);
        $user = $first->map($this->users->userIdOf(...))->filter(static fn (string $userId): bool => in_array(
            $userId,
            $memberIds,
            strict: true,
        ));

        return $user->orElse($first);
    }
}
