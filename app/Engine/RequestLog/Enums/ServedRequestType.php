<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Who a request the journal served was for.
 */
enum ServedRequestType: string
{
    use ComparesSelf;

    /**
     * A page somebody opened, or a part of one.
     */
    case Page = 'page';

    /**
     * A call of a program, such as the driver of an agent or a tool.
     */
    case Program = 'program';

    /**
     * A call a program makes again and again to see whether work waits for it.
     */
    case Poll = 'poll';
}
