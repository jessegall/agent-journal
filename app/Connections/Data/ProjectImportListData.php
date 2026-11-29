<?php

declare(strict_types=1);

namespace App\Connections\Data;

use App\Models\Projects\ProjectImport;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the owner's imports, newest first, and where the next page starts.
 */
#[TypeScript]
final class ProjectImportListData extends Data
{
    /**
     * @param  list<ProjectImportRowData>  $rows
     */
    public function __construct(
        #[DataCollectionOf(ProjectImportRowData::class)]
        public readonly array $rows,
        public readonly string|null $nextCursor,
    ) {}

    /**
     * @param  CursorPaginator<int, ProjectImport>  $page
     */
    public static function fromPage(CursorPaginator $page): self
    {
        return new self(
            array_values(array_map(ProjectImportRowData::fromImport(...), $page->items())),
            $page->nextCursor()?->encode(),
        );
    }
}
