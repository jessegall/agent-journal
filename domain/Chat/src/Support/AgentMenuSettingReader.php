<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\DomainRegistry;
use App\Http\Data\ReaderSettingData;
use Domain\Chat\Contracts\AgentMenuSetting;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * Reads the settings other domains add to the pop-up of a chat's agent.
 */
final readonly class AgentMenuSettingReader
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * Every setting that has a choice for the agent.
     *
     * @param  AgentContract  $agent
     * @return list<ReaderSettingData>
     */
    public function settingsOf(AgentContract $agent): array
    {
        $settings = [];

        foreach ($this->domains->extensionsOf(AgentMenuSetting::class) as $extension) {
            array_push($settings, ...$extension->settingOf($agent));
        }

        return $settings;
    }
}
