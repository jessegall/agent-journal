<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures\Marks;

use App\Deprecated\States\Contracts\Events\Event;
use Domain\Chat\Contracts\Marks\ChatMark;

/**
 * The mark the registry tests' factories make, holding the event it was made from.
 */
final readonly class FixtureMark implements ChatMark
{
    public function __construct(public Event $event) {}

    public function changes(): iterable
    {
        return [];
    }
}
