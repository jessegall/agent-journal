<?php

declare(strict_types=1);

namespace Domain\Instructions\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Instructions\Http\Filters\InstructionListFilter;
use Domain\Instructions\Models\UserInstruction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<UserInstruction>
 */
#[Name('instructions_index')]
#[Description('instructions.mcp.tools.index.description')]
final class IndexInstructionsTool extends IndexTool
{
    #[Override]
    protected function query(Request $request): Builder
    {
        return UserInstruction::reachableQuery()->written()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'title' => $record->shownTitle(),
            'text' => $record->body,
            'status' => $record->status->value,
            'enabled' => $record->is_enabled,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return InstructionListFilter::class;
    }
}
