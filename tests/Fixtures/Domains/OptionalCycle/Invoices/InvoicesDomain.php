<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalCycle\Invoices;

use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\OptionalCycle\Billing\BillingDomain;

final class InvoicesDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires Billing.';
    }

    public function requires(): array
    {
        return [BillingDomain::class];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
