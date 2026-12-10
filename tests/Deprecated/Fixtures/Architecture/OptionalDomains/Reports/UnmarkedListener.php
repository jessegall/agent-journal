<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\OptionalDomains\Reports;

use Tests\Fixtures\Architecture\OptionalDomains\Notifications\SendNotice;

final class UnmarkedListener
{
    public function handle(): SendNotice
    {
        return new SendNotice();
    }
}
