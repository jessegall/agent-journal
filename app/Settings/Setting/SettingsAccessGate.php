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
        if (! $this->isAllowed()) {
            throw SettingsAccessRefused::forActor();
        }
    }

    /**
     * Whether the acting actor may change the settings: the owner may.
     */
    public function isAllowed(): bool
    {
        return $this->actor->hasActor() && $this->access->allows($this->actor->actor());
    }
}
