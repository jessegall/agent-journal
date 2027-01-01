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
    case Names = 'names';
    case Changed = 'changed';
    case Text = 'text';
    case Usages = 'usages';

    /**
     * Whether the question searches the files, which an older reader cannot.
     */
    public function isSearch(): bool
    {
        return $this === self::Names || $this === self::Text || $this === self::Usages;
    }
}
