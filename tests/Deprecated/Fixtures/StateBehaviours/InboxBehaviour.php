<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBehaviours;

use App\Inboxes\Events\InboxOpened;
use App\Deprecated\States\Behaviors\Behaviour;

final class InboxBehaviour extends Behaviour
{
    public function __construct(private readonly string $inbox) {}

    public function onInboxOpened(InboxOpened $event): InboxOpened
    {
        return new InboxOpened($this->inbox);
    }
}
