<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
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
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingOf(AgentContract $agent): Option
    {
        if (! $agent->worksInAgentContainer) {
            return None::create();
        }

        $provider = $this->providers->ofDriver($agent->driver);
        $current = $provider->fittingCompactWindow($agent->model, $agent->compactWindow);
        $choices = array_map(self::choiceOf($agent, $current, ?), [0, ...$provider->compactWindows($agent->model)]);

        return new Some(ReaderSettingData::from([
            'title' => __('chat.agent_compaction.title'),
            'choices' => $choices,
        ]));
    }

    /**
     * The choice that has the agent compact its context after the window, in tokens. The current one says so when it
     * stands in for a chosen size that is too large for the model.
     */
    private static function choiceOf(AgentContract $agent, int $current, int $window): ReaderChoiceData
    {
        $isCurrent = $window === $current;
        $size = self::sizeOf($window);

        $label = match (true) {
            $window === 0 => __('chat.agent_compaction.auto'),
            $isCurrent && $agent->compactWindow > $window => __('chat.agent_compaction.largest', ['size' => $size]),
            default => __('chat.agent_compaction.window', ['size' => $size]),
        };

        $action = PageActionData::ofCommand($label, UpdateAgentCommand::class, $agent->id, [
            'compactWindow' => $window,
        ]);

        return ReaderChoiceData::ofAction($action, $isCurrent);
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
