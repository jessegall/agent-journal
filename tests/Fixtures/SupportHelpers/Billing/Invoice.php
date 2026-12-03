<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportHelpers\Billing;

use Tests\Fixtures\SupportHelpers\Support\Concerns\FormatsInvoices;
use Tests\Fixtures\SupportHelpers\Support\Concerns\FormatsMoney;

final class Invoice
{
    use FormatsInvoices;
    use FormatsMoney;
}
