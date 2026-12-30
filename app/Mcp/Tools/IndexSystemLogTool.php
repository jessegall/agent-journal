<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\SystemLog\Data\LoggedExceptionData;
use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Engine\SystemLog\Policies\SystemLogEntryPolicy;
use App\Http\Filters\SystemLogFilter;
use App\Mcp\Attributes\UseWords;
use App\Mcp\IndexTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists what the journal logged, a few words on each entry.
 *
 * @extends IndexTool<SystemLogEntry>
 */
#[Name('system_log_index')]
#[UseWords('core.mcp.tools.index_system_log.done')]
#[Description('core.mcp.tools.index_system_log.description')]
final class IndexSystemLogTool extends IndexTool
{
    /**
     * The most characters of a message the list gives.
     */
    private const int MESSAGE_CHARACTER_LIMIT = 300;

    protected bool $isNumbered = false;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly SystemLogEntryPolicy $policy,
    ) {}

    /**
     * What the journal logged, for its owners and the agents that work for them alone.
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        $entries = SystemLogEntry::query()->newestFirst()->containingWords($request->string('words')->toString());

        if (! $this->policy->access($this->current->actor())) {
            $entries->whereKey([]);
        }

        return $entries;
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
        $entry = $record->asResource();

        return [
            'id' => $entry->id,
            'severity' => $entry->severity->value,
            'message' => Str::limit($entry->message, self::MESSAGE_CHARACTER_LIMIT),
            'timesLogged' => $entry->timesLogged,
            'lastLoggedAt' => $entry->lastLoggedAt->toIso8601String(),
            ...$entry->source->map(static fn (string $source): array => ['source' => $source])->getOrElse([]),
            ...$entry->exception->map(self::placeOf(...))->getOrElse([]),
        ];
    }

    /**
     * What was thrown, and where.
     *
     * @param  LoggedExceptionData  $exception
     * @return array{exception: string, at: string}
     */
    private static function placeOf(LoggedExceptionData $exception): array
    {
        return [
            'exception' => $exception->class,
            'at' => "{$exception->file}:{$exception->line}",
        ];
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
