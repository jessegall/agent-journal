<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\RootModel;

/**
 * @template TReturn = mixed
 *
 * One action, with its actor, its targets and its Data written out as properties.
 */
abstract readonly class Command implements BusMessage
{
    /**
     * The ids, by their class, of the roots the command changes without a target for them, such as the inboxes its text
     * names: the bus locks them together with its targets, and skips one that is gone.
     *
     * @return array<class-string<RootModel>, list<string>>
     */
    public function furtherRootIds(): array
    {
        return [];
    }
}
