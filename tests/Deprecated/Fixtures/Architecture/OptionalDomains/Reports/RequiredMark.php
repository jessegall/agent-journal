<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\OptionalDomains\Reports;

use App\Deprecated\Domains\Attributes\DependsOn;
use Tests\Fixtures\Architecture\OptionalDomains\Accounts\AccountsDomain;

#[DependsOn(AccountsDomain::class)]
final class RequiredMark {}
