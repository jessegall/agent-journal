<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Projects\Dto\WorkingAgent;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Events\StorageLockEvent;
use Domain\Projects\Http\Support\WorkingAgentReader;
use Domain\Projects\Models\Project;
use Override;

/**
 * The agents working in a project, added to its reader: each with its folder, its branch, whether it writes now and
 * Review for the files it changed.
 */
final readonly class ProjectAgentsReaderExtension implements ReaderExtension
{
    public function __construct(private WorkingAgentReader $agents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        if ($record->isOf(Project::class)) {
            return $this->withAgentsOf($reader, $record->id);
        }

        return $reader;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if ($record->isOf(Project::class)) {
            return [ProjectEvent::class, StorageLockEvent::class];
        }

        return [];
    }

    /**
     * The reader with a section of the agents working in the project, when there are any.
     */
    private function withAgentsOf(RecordReaderData $reader, string $projectId): RecordReaderData
    {
        $agents = $this->agents->agentsOf(Project::query()->findOrFail($projectId));

        if ($agents === []) {
            return $reader;
        }

        $lines = array_map(self::lineOf(...), $agents);

        return $reader->withFactSection(__('projects.agents_reader_extension.section'), $lines);
    }

    /**
     * The agent's name, with where it works and what goes on under it.
     */
    private static function lineOf(WorkingAgent $agent): ReaderLineData
    {
        $line = $agent->state
            ->map(static fn (ReaderStateData $state): string => __('projects.agents_reader_extension.line', [
                'place' => $agent->place,
                'state' => $state->label,
            ]))
            ->getOrElse($agent->place);

        foreach ($agent->review as $review) {
            return ReaderLineData::withLineAndAction($agent->name, $line, $review);
        }

        return ReaderLineData::withLineUnder($agent->name, $line);
    }
}
