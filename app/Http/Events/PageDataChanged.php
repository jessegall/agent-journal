<?php

declare(strict_types=1);

namespace App\Http\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Enums\PageData;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * One page read became stale.
 */
final readonly class PageDataChanged implements ClientUpdate, WebEvent
{
    use DefersUntilCommit;

    public function __construct(public PageData $data) {}
}
