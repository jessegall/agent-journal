<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalChain\Gamma;

use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\OptionalChain\Alpha\AlphaDomain;

final class GammaDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires Alpha.';
    }

    public function requires(): array
    {
        return [AlphaDomain::class];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
