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
     * The windows to choose from, in tokens, as Claude Code offers them; 0 leaves it to the agent's driver.
     */
    private const array WINDOWS = [0, 400_000, 500_000, 600_000, 700_000, 800_000, 900_000, 1_000_000];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingOf(AgentContract $agent): Option
    {
        if (! $agent->worksInAgentContainer) {
            return None::create();
        }

        $choices = array_map(self::choiceOf($agent, ?), self::WINDOWS);

        return new Some(ReaderSettingData::from([
            'title' => __('chat.agent_compaction.title'),
            'choices' => $choices,
        ]));
    }

    /**
     * The choice that has the agent compact its context after the window, in tokens.
     */
    private static function choiceOf(AgentContract $agent, int $window): ReaderChoiceData
    {
        if ($window === 0) {
            $label = __('chat.agent_compaction.auto');
        } else {
            $label = __('chat.agent_compaction.window', ['size' => self::sizeOf($window)]);
        }

        $action = PageActionData::ofCommand($label, UpdateAgentCommand::class, $agent->id, [
            'compactWindow' => $window,
        ]);

        return ReaderChoiceData::ofAction($action, $agent->compactWindow === $window);
    }

    /**
     * The window in the words Claude Code uses: 400k, 1M.
     */
    private static function sizeOf(int $window): string
    {
        if ($window >= 1_000_000) {
            return intdiv($window, 1_000_000).'M';
        }

        return intdiv($window, 1_000).'k';
    }
}
