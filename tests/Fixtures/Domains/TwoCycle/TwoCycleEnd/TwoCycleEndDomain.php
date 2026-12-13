<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\TwoCycle\TwoCycleEnd;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\TwoCycle\TwoCycleStart\TwoCycleStartDomain;

final class TwoCycleEndDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain in a cycle of two.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [TwoCycleStartDomain::class],
        );
    }
}
