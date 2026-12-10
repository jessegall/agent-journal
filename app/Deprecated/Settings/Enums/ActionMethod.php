<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Enums;

/**
 * The HTTP method of an action a domain declares.
 *
 * @deprecated
 */
enum ActionMethod: string
{
    case Get = 'GET';
    case Post = 'POST';
    case Patch = 'PATCH';
    case Delete = 'DELETE';
}
