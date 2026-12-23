<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;

/**
 * The history of an automation, the newest run first, with the action that runs it now.
 */
final class AutomationHistoryData extends JournalData
{
    /**
     * @param  list<AutomationRunRowData>  $runs
     * @param  Option<PageActionData>  $runNow  none for who may not change the automation
     */
    public function __construct(public readonly array $runs, public readonly Option $runNow) {}
}
