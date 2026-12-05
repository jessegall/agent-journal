<?php

declare(strict_types=1);

namespace Domain\Reminders\Repositories\Support;

use App\Access\Contracts\CurrentAuthorizer;
use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\Policies\ReminderPolicy;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reads the calling actor's own reminders, open ones first by due time, once the actor may read reminders at all;
 * nobody reads another actor's.
 */
final readonly class ReminderReader
{
    public function __construct(private CurrentActor $actors, private CurrentAuthorizer $authorizer) {}

    /**
     * @return Builder<Reminder>
     *
     * @throws ActorNotAllowed
     */
    public function owned(): Builder
    {
        $this->authorizer->authorize(ReminderPolicy::class, Reminder::class, AccessType::Read);

        return Reminder::query()->ownedBy($this->actors->actor())->inDueOrder();
    }
}
