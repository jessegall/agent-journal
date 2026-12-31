<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What can be asked of the files of a project; there is nothing else.
 */
#[TypeScript]
enum ProjectQuestionType: string
{
    use ComparesSelf;

    case Folder = 'folder';
    case File = 'file';
}
