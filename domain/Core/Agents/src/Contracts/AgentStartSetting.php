<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Http\Data\ReaderSettingData;

/**
 * A setting another domain shows below the switch for starting agents, while that is on.
 */
interface AgentStartSetting
{
    /**
     * The setting as it is for the agent.
     */
    public function settingOf(AgentContract $agent): ReaderSettingData;
}
