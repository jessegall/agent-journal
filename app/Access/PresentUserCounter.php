<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Models\User;
use App\Actors\Contracts\ActiveActorCounter;
use App\Agents\Status\Contracts\UserPresenceCounter;
use App\Messages\Contracts\AdmittedRecipients;
use Carbon\CarbonImmutable;

/**
 * Counts the present users in one count query: a fresh presence row of a user the journal admits now. A user has one
 * row, so two tabs or devices count one.
 */
final readonly class PresentUserCounter implements ActiveActorCounter
{
    public function __construct(
        private AdmittedRecipients $recipients,
        private UserPresenceCounter $presences,
    ) {}

    public static function type(): string
    {
        return User::storedType();
    }

    public function count(CarbonImmutable $observedAt): int
    {
        return $this->presences->freshCountAmong($this->recipients->userIds(), $observedAt);
    }
}
