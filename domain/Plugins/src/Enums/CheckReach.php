<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much of its folder a check reads: only what changed since the branch left the main branch, or the whole project.
 */
#[TypeScript]
enum CheckReach: string
{
    use ComparesSelf;

    case Changes = 'changes';
    case Project = 'project';

    /**
     * What a check reads, in words.
     */
    public function label(): string
    {
        return match ($this) {
            self::Changes => __('plugins.reach.changes'),
            self::Project => __('plugins.reach.project'),
        };
    }
}
