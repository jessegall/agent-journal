<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Scripts\Models\Script;

/**
 * Something happened to a value a script keeps between its runs.
 */
#[PlacedIn(Script::class, 'scriptId')]
#[PlacedIn(property: 'actorId', type: 'actor')]
#[PlacedIn(property: 'sharedStoreName', type: 'sharedStore')]
interface ScriptStoreValueEvent extends BusMessage
{
    /**
     * The id of the kept value the event is about.
     */
    public string $storeValueId { get; }

    /**
     * The script the value belongs to; none for a shared value.
     *
     * @var Option<string>
     */
    public Option $scriptId { get; }

    /**
     * The actor the value is kept for; none for one the script keeps for everybody.
     *
     * @var Option<string>
     */
    public Option $actorId { get; }

    /**
     * The name of a value every script shares, which is where such a value stands; none for a value of one script.
     *
     * @var Option<string>
     */
    public Option $sharedStoreName { get; }
}
