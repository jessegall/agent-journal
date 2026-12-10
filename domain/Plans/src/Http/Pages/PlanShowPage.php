<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\RecordReaderData;
use Domain\Plans\Http\Layouts\PlansPageLayout;
use Domain\Plans\Models\Phase;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One plan beside the list, with its phases and the ids of their tasks. Opening it changes nothing.
 */
final class PlanShowPage extends PlansPageLayout
{
    private const string STATUS_LABEL = 'Status';

    private const string PHASES_TITLE = 'Phases';

    protected function selectedKey(Request $request): string|null
    {
        return $this->planId($request);
    }

    protected function reader(Request $request): Option
    {
        $plan = $this->plans->findOrFail($this->planId($request));
        $phases = $this->plans->phasesOf($plan)->map(self::phaseLineOf(...))->all();
        $reader = RecordReaderData::from([
            'title' => "Plan {$plan->number}",
            'subtitle' => $plan->title,
            'fields' => [ReaderFieldData::from(['label' => self::STATUS_LABEL, 'value' => $plan->status->value])],
            'body' => $plan->brief,
            'sections' => [ReaderSectionData::from(['title' => self::PHASES_TITLE, 'lines' => $phases])],
        ]);

        return Some::create($reader);
    }

    /**
     * One phase as a line: its title, noted with its goal and the ids of its tasks.
     */
    private static function phaseLineOf(Phase $phase): ReaderLineData
    {
        $taskIds = implode(', ', $phase->asResource()->taskIds);
        $note = "{$phase->goal} Tasks: {$taskIds}";

        return ReaderLineData::from(['text' => $phase->title, 'note' => $note]);
    }

    /**
     * The id of the plan in the address.
     */
    private function planId(Request $request): string
    {
        return (string) $request->route('plan');
    }
}
