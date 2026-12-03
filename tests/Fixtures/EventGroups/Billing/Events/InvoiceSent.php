<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Billing\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A billing event on its own base.
 */
final readonly class InvoiceSent implements BillingEvent
{
    use DefersUntilCommit;
}
