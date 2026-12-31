<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Illuminate\Support\Number;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much of its folder a check reads: only what changed since the branch left the main branch, or the whole project.
 */
#[TypeScript]
enum RunReach: string
{
    use ComparesSelf;

    case Changes = 'changes';
    case Project = 'project';
    case Folders = 'folders';

    /**
     * What somebody can have checked; the search for folders is the journal's own.
     *
     * @var list<self>
     */
    public const array CHECKS = [self::Changes, self::Project];

    /**
     * What a check reads, in words.
     */
    public function label(): string
    {
        return match ($this) {
            self::Changes => __('plugins.reach.changes'),
            self::Project => __('plugins.reach.project'),
            self::Folders => __('plugins.reach.folders'),
        };
    }

    /**
     * How many files a check of this reach judges, in words.
     */
    public function filesLabel(int $files): string
    {
        $key = $this->is(self::Changes) ? 'plugins.reach.changed_files' : 'plugins.reach.files';

        return trans_choice($key, $files, ['files' => Number::format($files)]);
    }
}
