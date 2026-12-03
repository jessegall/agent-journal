<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Projects\Models\ProjectWorktree;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the agents' worktrees of a project, with the page it is and the last one.
 */
#[TypeScript]
final class ProjectWorktreeList extends Data
{
    /**
     * @param  list<ProjectWorktreeRow>  $worktrees
     */
    public function __construct(
        #[DataCollectionOf(ProjectWorktreeRow::class)]
        public readonly array $worktrees,
        public readonly int $page,
        public readonly int $lastPage,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, ProjectWorktree>  $page
     */
    public static function of(LengthAwarePaginator $page): self
    {
        $worktrees = array_map(ProjectWorktreeRow::of(...), array_values($page->items()));

        return new self(
            $worktrees,
            $page->currentPage(),
            $page->lastPage(),
        );
    }
}
