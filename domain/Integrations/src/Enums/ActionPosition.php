<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a request carries the value of an argument: in its path, its query, a header, one field of its body, or as the
 * whole body.
 */
enum ActionPosition: string
{
    use ComparesSelf;

    case Path = 'path';
    case Query = 'query';
    case Header = 'header';
    case Body = 'body';
    case WholeBody = 'whole_body';
}
