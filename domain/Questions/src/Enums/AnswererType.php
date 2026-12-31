<?php

declare(strict_types=1);

namespace Domain\Questions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether a user or an agent answered a question.
 */
enum AnswererType: string
{
    use ComparesSelf;

    case User = 'user';

    case Agent = 'agent';
}
