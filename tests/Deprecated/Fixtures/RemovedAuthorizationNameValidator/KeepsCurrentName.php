<?php

declare(strict_types=1);

namespace Tests\Fixtures\RemovedAuthorizationNameValidator;

use App\Access\ActorAbility;

final class KeepsCurrentName
{
    public function ability(): string
    {
        return ActorAbility::class;
    }
}
