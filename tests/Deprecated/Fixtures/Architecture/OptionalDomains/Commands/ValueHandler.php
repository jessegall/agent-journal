<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\OptionalDomains\Commands;

use App\Deprecated\Domains\Attributes\DependsOn;
use Tests\Fixtures\Architecture\OptionalDomains\Notifications\NotificationsDomain;

#[DependsOn(NotificationsDomain::class)]
final class ValueHandler
{
    public function handle(): int
    {
        return 1;
    }
}
