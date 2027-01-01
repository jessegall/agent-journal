<?php

declare(strict_types=1);

namespace Domain\Demos\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The check a demo's address failed in a browser.
 */
enum DemoAddressCheck: string
{
    use ComparesSelf;

    case Reach = 'reach';
    case Cookies = 'cookies';
    case Site = 'site';
}
