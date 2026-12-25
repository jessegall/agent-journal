<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a Git server says of a repository to an account.
 */
enum GitServerAnswer: string
{
    use ComparesSelf;

    case Open = 'open';
    case LoginRefused = 'login_refused';
    case NotFound = 'not_found';
}
