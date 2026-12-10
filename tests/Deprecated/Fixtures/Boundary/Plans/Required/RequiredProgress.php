<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\Plans\Required;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Deprecated\Bus\Contracts\CommandFactCollector;
use App\Deprecated\Bus\Exceptions\RaisedOutsideUnit;
use App\Deprecated\Records\Exceptions\RecordWriteRefused;

/**
 * A domain listener the command's transaction requires, using the seams and exceptions Core exports for it.
 */
#[InCommandTransaction]
final readonly class RequiredProgress
{
    public function __construct(private CommandFactCollector $lifecycle) {}

    /**
     * @return list<class-string>
     */
    public function namesItUses(): array
    {
        return [TransactionListenerConsent::class, RecordWriteRefused::class, RaisedOutsideUnit::class, $this->lifecycle::class];
    }
}
