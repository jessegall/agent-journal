<?php

declare(strict_types=1);

namespace Domain\Screenshots\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far the installation of the browser came.
 */
enum BrowserState: string
{
    use ComparesSelf;

    case Asked = 'asked';
    case Installing = 'installing';
    case Installed = 'installed';
    case Failed = 'failed';
}
