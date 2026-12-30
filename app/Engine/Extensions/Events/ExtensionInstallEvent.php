<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use App\Engine\Records\Attributes\RecordScoped;

/**
 * An install or a removal of one extension was asked for or ended.
 */
#[RecordScoped]
#[PlacedIn(property: 'extensionId', type: 'extension')]
interface ExtensionInstallEvent extends BusMessage
{
    /**
     * The extension it happened to.
     */
    public string $extensionId { get; }
}
