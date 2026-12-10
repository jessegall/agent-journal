<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners\Marks;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\States\Contracts\Events\Event;
use Domain\Chat\Contracts\Marks\ChatMark;

/**
 * Listens to one kind of event and makes its chat mark; Chat registers each factory against the event class or interface
 * it covers.
 *
 * @template-contravariant TEvent of Event
 *
 * @template-covariant TMark of ChatMark
 *
 * @deprecated
 */
abstract class ChatMarkFactory implements Listener
{
    /**
     * @param  TEvent  $event
     * @return TMark
     */
    abstract public function make(Event $event): ChatMark;
}
