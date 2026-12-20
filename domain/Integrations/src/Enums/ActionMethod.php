<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How an action of an imported service is done: one of the HTTP methods, or a call of a remote tool.
 */
enum ActionMethod: string
{
    use ComparesSelf;

    case Get = 'GET';
    case Post = 'POST';
    case Put = 'PUT';
    case Patch = 'PATCH';
    case Delete = 'DELETE';
    case Tool = 'TOOL';
}
