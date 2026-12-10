<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\TwoCycle\TwoCycleStart;

use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\TwoCycle\TwoCycleEnd\TwoCycleEndDomain;

final class TwoCycleStartDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain in a cycle of two.';
    }

    public function requires(): array
    {
        return [TwoCycleEndDomain::class];
    }
}
