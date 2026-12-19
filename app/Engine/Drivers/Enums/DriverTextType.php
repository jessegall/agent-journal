<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a text is that a program writes during a turn: what the agent thinks, or words of its answer.
 */
#[TypeScript]
enum DriverTextType: string
{
    use ComparesSelf;

    case Thinking = 'thinking';

    case Reply = 'reply';
}
