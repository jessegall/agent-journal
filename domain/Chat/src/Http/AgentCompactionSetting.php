<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use Domain\Chat\Contracts\AgentMenuSetting;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Override;

/**
 * How full the context of an agent gets before it is compacted. An agent in a terminal has no such choice: its own
 * settings decide it there.
 */
final readonly class AgentCompactionSetting implements AgentMenuSetting
{
    /**
     * The percents to choose from; 0 leaves it to the agent's driver.
     */
    private const array PERCENTS = [0, 50, 60, 70, 80];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingOf(AgentContract $agent): Option
    {
        if (! $agent->driver::worksInAgentContainer()) {
            return None::create();
        }

        $choices = array_map(static fn (int $percent): ReaderChoiceData => self::choiceOf($agent, $percent), self::PERCENTS);

        return new Some(ReaderSettingData::from([
            'title' => __('chat.agent_compaction.title'),
            'choices' => $choices,
        ]));
    }

    /**
     * The choice that has the agent compacted at the percent.
     */
    private static function choiceOf(AgentContract $agent, int $percent): ReaderChoiceData
    {
        $label = $percent === 0
            ? __('chat.agent_compaction.almost_full')
            : __('chat.agent_compaction.at', ['percent' => $percent]);

        $action = PageActionData::ofCommand($label, UpdateAgentCommand::class, $agent->id, ['compactPercent' => $percent]);

        return ReaderChoiceData::ofAction($action, $agent->compactPercent === $percent);
    }
}
