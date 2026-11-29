<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Events;

use App\Contracts\Events\Event;

/**
 * A card was dealt; a handler gives it as an AfterCommit, so it publishes after the commit in its place.
 */
final readonly class CardDealt implements Event
{
    public function __construct(public string $card) {}
}
