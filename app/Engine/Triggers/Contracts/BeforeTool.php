<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Contracts;

use App\Engine\States\Data\ToolRuleData;
use App\Engine\Triggers\Data\TriggerConditionData;

/**
 * A trigger that holds a tool back before it runs.
 */
interface BeforeTool extends Trigger
{
    /**
     * The rules that refuse the tool with the reason; none when the condition names nothing.
     *
     * @param  TriggerConditionData  $condition
     * @param  string  $reason
     * @return list<ToolRuleData>
     */
    public function rules(TriggerConditionData $condition, string $reason): array;
}
