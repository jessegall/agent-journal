<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a file of a project is shown.
 */
#[TypeScript]
enum ProjectFileType: string
{
    use ComparesSelf;

    case Text = 'text';
    case Picture = 'picture';
}
