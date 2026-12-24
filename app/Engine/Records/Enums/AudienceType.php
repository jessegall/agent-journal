<?php

declare(strict_types=1);

namespace App\Engine\Records\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * With whom a record can be shared.
 */
enum AudienceType: string
{
    use ComparesSelf;

    case Actor = 'actor';
    case Project = 'project';
}
