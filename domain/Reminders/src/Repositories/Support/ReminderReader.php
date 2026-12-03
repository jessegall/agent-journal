<?php

declare(strict_types=1);

namespace Domain\Reminders\Repositories\Support;

use App\Access\Contracts\CurrentAuthorizer;
use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use Domain\Reminders\Data\ReminderCard;
use Domain\Reminders\Data\ReminderList;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\Policies\ReminderPolicy;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reads one page of the calling actor's own reminders, 25 to a page, open ones first by due time, once the actor may
 * read reminders at all; nobody reads another actor's.
 */
final readonly class ReminderReader
{
    public const int PER_PAGE = 25;

    public function __construct(private CurrentActor $actors, private CurrentAuthorizer $authorizer) {}

    /**
     * @throws ActorNotAllowed
     */
    public function own(int $page): ReminderList
    {
        $query = $this->ordered();
        $total = $query->clone()->count();
        $cards = $query->forPage($page, self::PER_PAGE)->get()->map(self::card(...));

        return ReminderList::from([
            'cards' => array_values($cards->all()),
            'page' => $page,
            'perPage' => self::PER_PAGE,
            'total' => $total,
        ]);
    }

    /**
     * @return Builder<Reminder>
     */
    private function ordered(): Builder
    {
        $this->authorizer->authorize(ReminderPolicy::class, Reminder::class, AccessType::Read);

        return Reminder::query()->ownedBy($this->actors->actor())->inDueOrder();
    }

    private static function card(Reminder $reminder): ReminderCard
    {
        $reminderResource = $reminder->asResource();

        return new ReminderCard(
            $reminderResource->id,
            $reminderResource->title,
            $reminderResource->dueAt,
            $reminderResource->status,
        );
    }
}
