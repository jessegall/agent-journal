<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportCode\Billing;

use Tests\Fixtures\SupportCode\Support\Concerns\FormatsInvoices;
use Tests\Fixtures\SupportCode\Support\Concerns\FormatsMoney;

final class Invoice
{
    use FormatsInvoices;
    use FormatsMoney;
}
