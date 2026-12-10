<?php

declare(strict_types=1);

namespace Tests\Fixtures\RemovedAuthorizationNameValidator;

final class UsesRemovedName
{
    public function grant(): string
    {
        return AbilityGrant::class;
    }
}
