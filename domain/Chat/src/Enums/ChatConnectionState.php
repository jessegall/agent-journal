<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How the line of a shared chat to the other place is.
 */
#[TypeScript]
enum ChatConnectionState: string
{
    case Connected = 'connected';
    case Away = 'away';
    case Ended = 'ended';
}
