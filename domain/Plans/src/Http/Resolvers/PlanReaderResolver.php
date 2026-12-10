<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Models\Phase;
use Domain\Plans\PlansStore;

/**
 * The plan the address names, as the reader beside the list shows it: its phases and the ids of their tasks.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class PlanReaderResolver implements PageResolver
{
    private const string STATUS_LABEL = 'Status';

    private const string PHASES_TITLE = 'Phases';

    public function __construct(private PlanRequest $request, private PlansStore $plans) {}

    /**
     * The plan's reader.
     */
    public function resolve(): RecordReaderData
    {
        $plan = $this->request->plan();
        $phases = $this->plans->phasesOf($plan)->map(self::phaseLineOf(...))->all();

        return RecordReaderData::titled("Plan {$plan->number}")
            ->withSubtitle($plan->title)
            ->withField(self::STATUS_LABEL, $plan->status->value)
            ->withBody($plan->brief)
            ->withSection(self::PHASES_TITLE, $phases);
    }

    /**
     * One phase as a line: its title, noted with its goal and the ids of its tasks.
     */
    private static function phaseLineOf(Phase $phase): ReaderLineData
    {
        $taskIds = implode(', ', $phase->asResource()->taskIds);
        $note = "{$phase->goal} Tasks: {$taskIds}";

        return new ReaderLineData($phase->title, $note);
    }
}
