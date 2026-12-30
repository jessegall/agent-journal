<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Extensions;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Enums\SpotlightType;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentStopAccess;
use Override;

/**
 * Stop agent in the Spotlight, which then asks which of the agents at work.
 */
final readonly class StopAgentSpotlight implements SpotlightSource
{
    /**
     * The most turns at work the line reads.
     */
    private const int AGENT_LIMIT = 20;

    public function __construct(
        private DriverRunStore $runs,
        private AgentStopAccess $access,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $running = $this->runs->findMany(DriverRunFilters::all()->working()->unstopped()->limit(self::AGENT_LIMIT));
        $actorIds = $running->map(static fn (DriverRunContract $run): string => $run->actorId)->values()->all();
        $agents = Agent::query()->listed()->forActorIds($actorIds)->get()->keyBy('actor_id');
        $viewer = $this->current->actor();
        $stops = [];

        foreach ($running as $run) {
            if ($agents->has($run->actorId) && $this->access->allowsRun($viewer, $run)) {
                $stops[] = self::stopOf($run, $agents->get($run->actorId)->name);
            }
        }

        if ($stops === []) {
            return [];
        }

        $item = MenuItemData::options('stop-agent', __('agents.spotlight.stop'), $stops, Icon::Stop);

        return [SpotlightItemData::of(SpotlightType::Action, $item->asDangerous())];
    }

    /**
     * The item that stops the turn of the run, once confirmed.
     */
    private static function stopOf(DriverRunContract $run, string $name): MenuItemData
    {
        $stop = PageActionData::ofCommand($name, StopDriverRunCommand::class, $run->id)
            ->withConfirm(__('agents.spotlight.stop_question', ['name' => $name]))
            ->withConfirmLabel(__('agents.spotlight.stop'))
            ->withIcon(Icon::Stop)
            ->asDangerous();

        return MenuItemData::fromPageActionData($stop);
    }
}
