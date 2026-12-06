<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models\Shop;

use App\Domains\Domain;
use App\Support\NamespaceExports;

final class ShopDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain for the model conventions.';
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
