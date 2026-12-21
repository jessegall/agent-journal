<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why an agent has to start: for the first time in its chat, after an update that changed its image, or again.
 */
enum StartCause: string
{
    use ComparesSelf;

    case First = 'first';
    case Update = 'update';
    case Again = 'again';
}
