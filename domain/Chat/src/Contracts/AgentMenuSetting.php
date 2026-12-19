<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\ReaderSettingData;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * A setting another domain adds to the pop-up of a chat's agent, below its model and effort.
 */
interface AgentMenuSetting
{
    /**
     * The setting as it is for the agent; none for an agent that has no such choice.
     *
     * @param  AgentContract  $agent
     * @return Option<ReaderSettingData>
     */
    public function settingOf(AgentContract $agent): Option;
}
