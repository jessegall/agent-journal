<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalCycle\Billing;

use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\OptionalCycle\Invoices\InvoicesDomain;

final class BillingDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that optionally requires Invoices, which requires it.';
    }

    public function requires(): array
    {
        return [];
    }

    public function optionalRequires(): array
    {
        return [InvoicesDomain::class];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
