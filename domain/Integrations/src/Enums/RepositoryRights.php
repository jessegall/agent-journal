<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an account may do with a repository it reaches.
 */
enum RepositoryRights
{
    use ComparesSelf;

    case Read;
    case Write;
}
