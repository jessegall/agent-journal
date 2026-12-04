<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures\Marks;

use App\States\Contracts\Events\Event;
use Domain\Chat\Contracts\Marks\ChatMark;
use Domain\Chat\Listeners\Marks\ChatMarkFactory;

/**
 * A factory the registry tests register, told apart from the other by its class.
 *
 * @extends ChatMarkFactory<Event, FixtureMark>
 */
final class ExactMarkFactory extends ChatMarkFactory
{
    public function make(Event $event): FixtureMark
    {
        return new FixtureMark($event);
    }
}
