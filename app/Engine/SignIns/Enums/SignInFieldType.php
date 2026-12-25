<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What is filled in at a field of a sign-in.
 */
#[TypeScript]
enum SignInFieldType: string
{
    use ComparesSelf;

    case Text = 'text';

    /**
     * It stays hidden, and is used once and never kept.
     */
    case Password = 'password';

    /**
     * It stays hidden and is kept, so a key that was saved before can take its place.
     */
    case Key = 'key';
}
