<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

/**
 * A profile another domain ships, which users choose like those of the journal.
 */
interface ShippedProfile extends HiddenProfile
{
    /**
     * What the profile is for, in a line for people.
     */
    public function description(): string;

    /**
     * The name of what brings it, as a user knows it.
     */
    public function broughtBy(): string;
}
