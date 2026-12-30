<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

/**
 * Gives the profiles a domain ships now. One that is given no longer is taken away unless a user changed it.
 */
interface ShippedProfileSource
{
    /**
     * The profiles, each found again by its key.
     *
     * @return list<ShippedProfile>
     */
    public function profiles(): array;
}
