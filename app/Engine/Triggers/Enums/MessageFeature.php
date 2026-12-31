<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a shown message has besides its words.
 */
enum MessageFeature: string
{
    use ComparesSelf;

    case Reply = 'reply';
    case NeedsAnswer = 'needs_answer';
    case HasFile = 'has_file';
}
