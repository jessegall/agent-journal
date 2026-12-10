<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\OptionalDomains\Reports;

use App\Deprecated\Domains\Contracts\DomainAvailability;

final readonly class SwitchValidator
{
    public function __construct(private DomainAvailability $domains) {}

    public function isNotifying(): bool
    {
        return $this->domains->isEnabled('Notifications');
    }
}
