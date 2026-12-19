<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether the record of a card goes on, waits for somebody or has ended.
 */
#[TypeScript]
enum RecordCardStatus: string
{
    use ComparesSelf;
    case Open = 'open';
    case Waiting = 'waiting';
    case Ended = 'ended';
}
