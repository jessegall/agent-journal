<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ThreeCycle\ThreeCycleMiddle;

use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\ThreeCycle\ThreeCycleEnd\ThreeCycleEndDomain;

final class ThreeCycleMiddleDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain in a cycle of three.';
    }

    public function requires(): array
    {
        return [ThreeCycleEndDomain::class];
    }
}
