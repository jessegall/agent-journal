<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Journal;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use App\Http\Data\PanelItemData;
use Domain\Chat\Contracts\StartedAgentWorkSource;
use Domain\Chat\Data\StartedAgentLogLineData;
use Domain\Chat\Dto\StartedAgentLogLine;
use Illuminate\Support\Collection;

/**
 * Reads the records a child agent works on and what it wrote about them, from every domain that keeps such records.
 */
final readonly class StartedAgentWorkReader
{
    public function __construct(
        private Journal $journal,
        private PanelItemSourceRegistry $items,
        private RecordPanelRegistry $panels,
    ) {}

    /**
     * The records the actor works on, each opening beside the chat, in the order of their groups.
     *
     * @param  string  $inboxId
     * @param  string  $actorId
     * @return list<PanelItemData>
     */
    public function recordsOf(string $inboxId, string $actorId): array
    {
        $records = [];

        foreach ($this->journal->extensions()->implementing(StartedAgentWorkSource::class)->all() as $source) {
            $model = $source->attribute(ForRecord::class)->model;
            $recordIds = $source->make()->recordIdsOf($actorId);

            foreach ($this->items->sourceOf($model)->itemsOf($recordIds) as $item) {
                foreach ($this->panels->addressOf($inboxId, RecordReference::to($model, $item->key)) as $href) {
                    $records[] = $item->opensAt($href);
                }
            }
        }

        return new Collection($records)
            ->sortBy(static fn (PanelItemData $item): int => $item->groupPosition())
            ->values()
            ->all();
    }

    /**
     * What the actor wrote about its work, the newest first.
     *
     * @param  string  $inboxId
     * @param  string  $actorId
     * @return list<StartedAgentLogLineData>
     */
    public function logOf(string $inboxId, string $actorId): array
    {
        return new Collection($this->sources())
            ->flatMap(static fn (StartedAgentWorkSource $source): array => $source->logOf($actorId))
            ->sortByDesc(static fn (StartedAgentLogLine $line): string => $line->key)
            ->map(fn (StartedAgentLogLine $line): StartedAgentLogLineData => StartedAgentLogLineData::ofLine(
                $line,
                $this->panels->addressOf($inboxId, $line->record),
            ))
            ->values()
            ->all();
    }

    /**
     * The event groups that change what any of the domains gives.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array
    {
        return array_merge(...array_map(
            static fn (StartedAgentWorkSource $source): array => $source->reloadSignals(),
            $this->sources(),
        ));
    }

    /**
     * Every domain's source.
     *
     * @return list<StartedAgentWorkSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(StartedAgentWorkSource::class)->make();
    }
}
