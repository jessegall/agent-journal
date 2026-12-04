<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviors;

use App\Inboxes\Events\InboxOpened;
use App\States\Behaviors\Behavior;

final class InboxBehavior extends Behavior
{
    public function __construct(private readonly string $inbox) {}

    public function onInboxOpened(InboxOpened $event): InboxOpened
    {
        return new InboxOpened($this->inbox);
    }
}
