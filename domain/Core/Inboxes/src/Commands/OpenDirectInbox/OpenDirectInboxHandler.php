<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\OpenDirectInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Models;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\NewInboxOwner;
use Domain\Core\Inboxes\Support\OutsiderPlaces;
use Domain\Core\Inboxes\Support\WriterWork;

#[Handles(OpenDirectInboxCommand::class)]
final readonly class OpenDirectInboxHandler extends CommandHandler
{
    public function __construct(
        private OutsiderPlaces $places,
        private ActorNameReader $names,
        private NewInboxOwner $owners,
        private WriterWork $work,
    ) {}

    /**
     * Locks both actors in the same order every time, then looks again for their shared inbox before making one.
     *
     * @param  list<Actor>  $members
     * @return Inbox
     */
    public function handle(array $members): Inbox
    {
        $this->places->assertNoneOf($members);

        [$actor, $other] = $members;

        Models\Actor::query()->whereKey([$actor->actorId(), $other->actorId()])
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');

        return Inbox::query()->onlyBetween($actor, $other)->notArchived()->newestFirst()->option()
            ->getOrCall(function () use ($members, $actor, $other): Inbox {
                $data = CreateInboxData::new($this->labelFor($actor, $other));
                $ownerId = $this->owners->among([$actor->actorId(), $other->actorId()]);
                $inbox = Inbox::create($data, $ownerId, $this->work->subjects());

                foreach ($members as $member) {
                    $inbox->addMember($member);
                }

                return $inbox;
            });
    }

    /**
     * The name of an inbox of the two actors.
     */
    private function labelFor(Actor $actor, Actor $other): string
    {
        return __('inboxes.shared_inbox_resolver.label', [
            'actor' => $this->names->nameOf($actor->actorId()),
            'other' => $this->names->nameOf($other->actorId()),
        ]);
    }
}
