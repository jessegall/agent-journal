<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Projects;

use App\Deprecated\Http\Pages\ListPage\Data\ListPagePagerData;
use App\Deprecated\Projects\Models\ProjectWorktree;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\View\Projects\ProjectWorktreeItem;

/**
 * One page of the agents' worktrees of a project, with the page it is and the last one.
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectWorktreeList extends Data
{
    /**
     * @param  list<ProjectWorktreeItem>  $worktrees
     */
    public function __construct(
        #[DataCollectionOf(ProjectWorktreeItem::class)]
        public readonly array $worktrees,
        public readonly ListPagePagerData $pager,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, ProjectWorktree>  $page
     */
    public static function of(LengthAwarePaginator $page): self
    {
        return self::from([
            'worktrees' => array_values($page->items()),
            'pager' => ListPagePagerData::fromPaginator($page),
        ]);
    }
}
