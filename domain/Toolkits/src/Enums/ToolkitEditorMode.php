<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the editor of a toolkit makes: a new toolkit, a copy of one, or a change to one.
 */
enum ToolkitEditorMode: string
{
    use ComparesSelf;

    case Create = 'create';
    case Copy = 'copy';
    case Edit = 'edit';
}
