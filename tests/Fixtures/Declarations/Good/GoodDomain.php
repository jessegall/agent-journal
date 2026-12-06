<?php

declare(strict_types=1);

namespace Tests\Fixtures\Declarations\Good;

use App\Domains\Domain;
use App\Support\NamespaceExports;

final class GoodDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain named the right way.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
