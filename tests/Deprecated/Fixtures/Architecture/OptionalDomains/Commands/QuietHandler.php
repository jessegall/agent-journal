<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\OptionalDomains\Commands;

use App\Deprecated\Domains\Attributes\DependsOn;
use Tests\Fixtures\Architecture\OptionalDomains\Notifications\NotificationsDomain;

#[DependsOn(NotificationsDomain::class)]
final class QuietHandler
{
    public function handle(): void
    {
        $notice = fn (): int => 1;
        $notice();
    }
}
