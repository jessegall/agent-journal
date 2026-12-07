<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Support;

use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use Domain\Reminders\Models\Reminder;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reads the calling actor's own reminders, open ones first by due time, once the actor may read reminders at all;
 * nobody reads another actor's.
 */
final readonly class ReminderReader
{
    public function __construct(private CurrentActor $actors, private Gate $authorizer) {}

    /**
     * @return Builder<Reminder>
     *
     * @throws ActorNotAllowed
     */
    public function owned(): Builder
    {
        if ($this->authorizer->denies(AccessType::Read->ability(), Reminder::class)) {
            throw ActorNotAllowed::to(AccessType::Read, 'reminder');
        }

        return Reminder::query()->ownedBy($this->actors->actor())->inDueOrder();
    }
}
