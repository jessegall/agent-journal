<?php

declare(strict_types=1);

namespace Tests\Fixtures\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * A Core listener the command's transaction requires.
 */
#[InCommandTransaction]
final class TransactionProgressListener
{
    public function handle(ClientUpdate $event): void {}
}
