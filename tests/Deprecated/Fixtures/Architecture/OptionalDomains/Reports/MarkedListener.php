<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\OptionalDomains\Reports;

use App\Deprecated\Domains\Attributes\DependsOn;
use Tests\Fixtures\Architecture\OptionalDomains\Notifications\NotificationsDomain;
use Tests\Fixtures\Architecture\OptionalDomains\Notifications\SendNotice;

#[DependsOn(NotificationsDomain::class)]
final class MarkedListener
{
    public function handle(): SendNotice
    {
        return new SendNotice();
    }
}
