<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What something in a folder of a project is. A link is shown and never followed.
 */
#[TypeScript]
enum ProjectEntryType: string
{
    use ComparesSelf;

    case Folder = 'folder';
    case File = 'file';
    case Link = 'link';
}
