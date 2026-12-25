<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Dto\RecordReceiver;

/**
 * Tells which agents the viewer can give a record to or share one with.
 */
interface RecordReceiverSource
{
    /**
     * Every agent the viewer can choose, the newest ones when there are very many.
     *
     * @return list<RecordReceiver>
     */
    public function receivers(): array;
}
