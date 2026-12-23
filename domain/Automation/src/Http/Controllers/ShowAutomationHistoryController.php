<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use Domain\Automation\Data\AutomationHistoryData;
use Domain\Automation\Http\Requests\AutomationHistoryRequest;
use Domain\Automation\Http\Support\AutomationHistoryReader;
use Domain\Automation\Models\Automation;

/**
 * Shows every run an automation keeps, to who may see it.
 */
#[Policy(Automation::class, Authorize::Read)]
final readonly class ShowAutomationHistoryController
{
    /**
     * The history of the automation.
     */
    public function __invoke(AutomationHistoryRequest $request, AutomationHistoryReader $history): AutomationHistoryData
    {
        return $history->historyOf($request->record());
    }
}
