<?php

declare(strict_types=1);

namespace App\Settings;

use App\Access\Models\User;
use App\Actors\Contracts\Actor;
use App\Settings\Contracts\SettingsAccessPolicy;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Lets into the settings exactly the actors who may use the journal: its configured owner.
 */
final readonly class OwnerSettingsAccess implements SettingsAccessPolicy
{
    public function __construct(private Gate $gate) {}

    public function allows(Actor $actor): bool
    {
        return $this->gate->forUser($actor)->allows('useJournal', User::class);
    }
}
