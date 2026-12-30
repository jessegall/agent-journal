<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Shell\Models\Process;
use App\Http\Filters\ProcessListFilter;
use App\Mcp\Attributes\UseWords;
use App\Mcp\IndexTool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists the processes the acting agent started, those that run or wait unless it asks for all.
 *
 * @extends IndexTool<Process>
 */
#[Name('processes_index')]
#[UseWords('core.mcp.tools.index_processes.done')]
#[Description('core.mcp.tools.index_processes.description')]
final class IndexProcessesTool extends IndexTool
{
    public function __construct(private readonly CurrentActor $current) {}

    #[Override]
    protected function query(Request $request): Builder
    {
        return Process::query()->forActor($this->current->actor()->actorId())->startedByTool()
            ->withoutOutput()
            ->newestFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'name' => $record->name->getOrElse($record->command),
            'status' => $record->isWaiting() ? 'waiting' : $record->status->value,
            'since' => $record->started_at->getOrElse((string) $record->created_at),
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return ProcessListFilter::class;
    }
}
