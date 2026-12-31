<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\ReaderSettingData;

/**
 * A setting another domain shows among an agent's own.
 */
interface AgentSetting
{
    /**
     * The setting as it is for the agent; none for an agent that has no such choice.
     *
     * @param  AgentContract  $agent
     * @return Option<ReaderSettingData>
     */
    public function settingOf(AgentContract $agent): Option;
}
