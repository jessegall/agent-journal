<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\IndexTool;
use Domain\Memory\Http\Filters\MemoryListFilter;
use Domain\Memory\Models\Memory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Memory>
 */
#[Name('memories_index')]
#[Description('memory.mcp.tools.index.description')]
final class IndexMemoriesTool extends IndexTool
{
    public function __construct(private readonly CurrentActor $current) {}

    #[Override]
    protected function query(Request $request): Builder
    {
        $actorId = $this->current->actor()->actorId();

        return Memory::query()->forActor($actorId)->heaviestFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'text' => $record->text,
            'weight' => $record->weight,
            'status' => $record->status->value,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return MemoryListFilter::class;
    }
}
