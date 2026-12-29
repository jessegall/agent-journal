<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use App\Engine\Records\Attributes\RecordScoped;

/**
 * Something that changed what the pages of one extension show.
 */
#[RecordScoped]
#[PlacedIn(property: 'extensionId', type: 'extension')]
interface ExtensionRecordEvent extends BusMessage
{
    /**
     * The extension it happened to.
     */
    public string $extensionId { get; }
}
