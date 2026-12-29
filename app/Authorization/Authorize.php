<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an actor wants to do with a record, each case the name of the policy method that decides it.
 */
enum Authorize: string
{
    use ComparesSelf;
    case Read = 'view';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Use = 'use';
    case Leave = 'leave';
    case Dismiss = 'dismiss';
}
