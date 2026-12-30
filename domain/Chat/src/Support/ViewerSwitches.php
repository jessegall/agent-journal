<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Actions\PageActionAccess;
use App\Http\Data\ReaderSettingData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentSwitchReader;
use Domain\Core\Agents\Data\AgentSwitchesData;

/**
 * Reads the switches of an agent the one who looks may turn.
 */
final readonly class ViewerSwitches
{
    public function __construct(
        private AgentSwitchReader $switches,
        private PageActionAccess $access,
        private CurrentActor $current,
    ) {}

    /**
     * The switches of the agent; none for an agent without them or a viewer who may not turn them.
     *
     * @return Option<AgentSwitchesData>
     */
    public function offeredFor(AgentContract $agent): Option
    {
        return $this->switches->switchesOf($agent)
            ->map($this->limited(...))
            ->filter(static fn (AgentSwitchesData $data): bool => $data->starting->choices !== []);
    }

    /**
     * The switches with only the choices the viewer may take.
     */
    private function limited(AgentSwitchesData $data): AgentSwitchesData
    {
        $viewer = $this->current->actor();
        $offered = fn (ReaderSettingData $setting): ReaderSettingData => $this->access->limit($setting, $viewer);
        $whileStarting = ReaderSettingData::withChoices(array_map($offered, $data->whileStarting));

        $apart = array_map($offered, $data->apart);

        return new AgentSwitchesData($offered($data->starting), $whileStarting, $data->isStarting, $apart);
    }
}
