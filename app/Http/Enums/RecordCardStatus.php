<?php

declare(strict_types=1);

namespace App\Http\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether the record of a card goes on, waits for somebody or has ended.
 */
#[TypeScript]
enum RecordCardStatus: string
{
    case Open = 'open';
    case Waiting = 'waiting';
    case Ended = 'ended';
}
