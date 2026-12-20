<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a request to an imported service signs in: with a bearer token, a user name and password, or a key in a header or
 * in the query.
 */
enum SignInType: string
{
    use ComparesSelf;

    case Bearer = 'bearer';
    case Basic = 'basic';
    case Header = 'header';
    case Query = 'query';
}
