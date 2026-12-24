<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\OpenDirectInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\OutsiderPlaces;

#[Handles(OpenDirectInboxCommand::class)]
final readonly class OpenDirectInboxHandler extends CommandHandler
{
    public function __construct(private OutsiderPlaces $places) {}

    /**
     * Locks both actors in the same order every time, then looks again for their shared inbox before making one.
     *
     * @param  CreateInboxData  $data
     * @param  list<Actor>  $members
     * @return Inbox
     */
    public function handle(CreateInboxData $data, array $members): Inbox
    {
        $this->places->assertNoneOf($members);

        [$actor, $other] = $members;

        Models\Actor::query()->whereKey([$actor->actorId(), $other->actorId()])
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');

        return Inbox::query()->onlyBetween($actor, $other)->notArchived()->newestFirst()->option()
            ->getOrCall(static function () use ($data, $members, $actor): Inbox {
                $inbox = Inbox::create($data, new Some($actor->actorId()));

                foreach ($members as $member) {
                    $inbox->addMember($member);
                }

                return $inbox;
            });
    }
}
