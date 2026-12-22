<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * When a project's plugin checks run: only when someone starts one, or also after an agent's edits to files they read.
 */
#[TypeScript]
enum CheckRuns: string
{
    use ComparesSelf;

    case Manual = 'manual';
    case AfterEdits = 'after_edits';

    /**
     * When the checks run, in words.
     */
    public function label(): string
    {
        return match ($this) {
            self::Manual => __('plugins.runs.by_hand'),
            self::AfterEdits => __('plugins.runs.after_edits'),
        };
    }
}
