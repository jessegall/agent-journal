<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalChain\OptionalChainEnd;

use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\OptionalChain\OptionalChainStart\OptionalChainStartDomain;

final class OptionalChainEndDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires Alpha.';
    }

    public function requires(): array
    {
        return [OptionalChainStartDomain::class];
    }
}
