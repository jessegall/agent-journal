<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Billing\Events;

/**
 * A billing event on its own base.
 */
final readonly class InvoiceSent implements BillingEvent
{
    use DefersUntilCommit;
}
