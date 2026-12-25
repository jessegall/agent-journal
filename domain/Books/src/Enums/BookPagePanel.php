<?php

declare(strict_types=1);

namespace Domain\Books\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands open with a page of a book: its comments, its history, or the page itself to write in.
 */
#[TypeScript]
enum BookPagePanel: string
{
    use ComparesSelf;

    case Comments = 'comments';

    case History = 'history';

    case Edit = 'edit';
}
