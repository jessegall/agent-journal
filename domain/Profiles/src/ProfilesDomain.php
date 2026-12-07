<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Domains\Domain;
use Domain\Scripts\ScriptsDomain;

/** The reviewed profiles an owner can use to configure agents. */
final class ProfilesDomain extends Domain
{
    public function description(): string
    {
        return 'Agent profiles and their revisions';
    }

    public function requires(): array
    {
        return [ScriptsDomain::class];
    }
}
