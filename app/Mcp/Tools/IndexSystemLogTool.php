<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Http\Filters\SystemLogFilter;
use App\Mcp\Attributes\UseWords;
use App\Mcp\IndexTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists what the journal logged, with the data and the exception of each entry.
 *
 * @extends IndexTool<SystemLogEntry>
 */
#[Name('system_log_index')]
#[Description('core.mcp.tools.index_system_log.description')]
#[UseWords('core.mcp.tools.index_system_log.done')]
final class IndexSystemLogTool extends IndexTool
{
    protected bool $isNumbered = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        return SystemLogEntry::query()->newestFirst()->containingWords($request->string('words')->toString());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function arguments(JsonSchema $schema): array
    {
        return ['words' => $schema->string()->description(__('core.mcp.tools.index_system_log.words'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemOf(Model $record): array
    {
        return $record->asResource()->toArray();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): string
    {
        return SystemLogFilter::class;
    }
}
