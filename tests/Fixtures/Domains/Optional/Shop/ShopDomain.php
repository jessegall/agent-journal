<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Optional\Shop;

use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\Optional\Mail\MailDomain;

final class ShopDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that optionally requires Mail.';
    }

    public function requires(): array
    {
        return [];
    }

    public function optionalRequires(): array
    {
        return [MailDomain::class];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
