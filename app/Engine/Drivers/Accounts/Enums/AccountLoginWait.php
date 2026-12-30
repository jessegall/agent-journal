<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a starting login waits for before its driver can run.
 */
#[TypeScript]
enum AccountLoginWait: string
{
    use ComparesSelf;

    case Docker = 'docker';
    case Image = 'image';
}
