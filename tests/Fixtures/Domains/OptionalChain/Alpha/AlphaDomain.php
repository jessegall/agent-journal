<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalChain\Alpha;

use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\OptionalChain\Beta\BetaDomain;

final class AlphaDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that optionally requires Beta.';
    }

    public function requires(): array
    {
        return [];
    }

    public function optionalRequires(): array
    {
        return [BetaDomain::class];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
