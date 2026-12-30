<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How the look at a link stands.
 */
enum ExtensionFetchState: string
{
    use ComparesSelf;
    case Looking = 'looking';
    case Missing = 'missing';
    case Found = 'found';
    case Choose = 'choose';
}
