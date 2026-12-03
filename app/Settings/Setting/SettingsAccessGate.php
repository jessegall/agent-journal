<?php

declare(strict_types=1);

namespace App\Settings\Setting;

use App\Actors\Contracts\CurrentActor;
use App\Settings\Contracts\SettingsAccessPolicy;
use App\Settings\Exceptions\SettingsAccessRefused;

/**
 * The one check before anyone inspects or changes settings: someone acts, and the access policy allows them.
 *
 * @internal
 */
final readonly class SettingsAccessGate
{
    public function __construct(private CurrentActor $actor, private SettingsAccessPolicy $access) {}

    /**
     * @throws SettingsAccessRefused
     */
    public function assertAllowed(): void
    {
        if (! $this->actor->hasActor() || ! $this->access->allows($this->actor->actor())) {
            throw SettingsAccessRefused::forActor();
        }
    }
}
