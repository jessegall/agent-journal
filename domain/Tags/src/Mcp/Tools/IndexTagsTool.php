<?php

declare(strict_types=1);

namespace Domain\Tags\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\IndexTool;
use Domain\Tags\Http\Filters\TagListFilter;
use Domain\Tags\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists the tags with a record the agent finds, the most used first.
 *
 * @extends IndexTool<Tag>
 */
#[Name('tags_index')]
#[Description('tags.mcp.tools.index.description')]
final class IndexTagsTool extends IndexTool
{
    protected bool $isNumbered = false;

    public function __construct(private readonly CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        return Tag::query()->mostUsedFirst($this->current->actor());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'tag' => $record->name,
            'records' => $record->tagged_records_count,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): string
    {
        return TagListFilter::class;
    }
}
