<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalChain\Beta;

use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\OptionalChain\Gamma\GammaDomain;

final class BetaDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires Gamma.';
    }

    public function requires(): array
    {
        return [GammaDomain::class];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
