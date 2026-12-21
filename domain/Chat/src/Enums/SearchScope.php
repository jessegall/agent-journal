<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an agent looked for the words shown in its chat.
 */
#[TypeScript]
enum SearchScope: string
{
    use ComparesSelf;

    case Code = 'code';
    case Files = 'files';
    case Journal = 'journal';
    case Web = 'web';
}
