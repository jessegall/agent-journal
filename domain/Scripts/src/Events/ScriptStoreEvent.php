<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Scripts\Models\Script;

/**
 * Something happened to several values of one script at once.
 */
#[PlacedIn(Script::class, 'scriptId')]
#[PlacedIn(property: 'actorIds', type: 'actor')]
interface ScriptStoreEvent extends BusMessage
{
    /**
     * The id of the script that keeps the values.
     */
    public string $scriptId { get; }

    /**
     * Who the values are kept for; none for those the script keeps for everybody.
     *
     * @var list<string>
     */
    public array $actorIds { get; }
}
