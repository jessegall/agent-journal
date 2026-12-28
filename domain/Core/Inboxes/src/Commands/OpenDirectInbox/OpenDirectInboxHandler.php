<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\OpenDirectInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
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
     * The inbox the two actors share, made when they have none.
     *
     * @param  list<Actor>  $members
     * @return Inbox
     */
    public function handle(array $members): Inbox
    {
        $this->places->assertNoneOf($members);

        [$actor, $other] = $members;

        return Inbox::query()->onlyBetween($actor, $other)->notArchived()->newestFirst()->option()
            ->getOrCall(function () use ($members, $actor, $other): Inbox {
                $data = CreateInboxData::new($this->labelFor($actor, $other));
                $inbox = Inbox::create($data, $this->owners->among([$actor->actorId(), $other->actorId()]));

                $inbox->keepWork($this->work->subjects());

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
        return __('inboxes.shared_inbox.label', [
            'actor' => $this->names->nameOf($actor->actorId()),
            'other' => $this->names->nameOf($other->actorId()),
        ]);
    }
}
