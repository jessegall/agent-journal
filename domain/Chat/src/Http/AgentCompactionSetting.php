<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\TerminalDriver;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use Domain\Chat\Contracts\AgentMenuSetting;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\ContextSizeReader;
use Domain\Core\Agents\Dto\ContextSize;
use Override;

/**
 * How full the context of an agent gets before it is compacted. A choice for a driver in a terminal is typed there, or
 * counts from its next start when that takes no such line.
 */
final readonly class AgentCompactionSetting implements AgentMenuSetting
{
    public function __construct(private AccountProviderRegistry $providers, private ContextSizeReader $sizes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingOf(AgentContract $agent): Option
    {
        $provider = $this->providers->ofDriver($agent->driver);
        $current = $provider->models()->fittingCompactWindow($agent->model, $agent->compactWindow);
        $windows = array_unique([0, ...$provider->models()->compactWindows($agent->model), $current]);

        sort($windows);

        $inherited = $this->sizes->inheritedByActor($agent->actorId);
        $choices = array_map(self::choiceOf($agent, $current, $inherited, ?), $windows);

        return new Some(ReaderSettingData::from([
            'title' => self::titleFor($agent->driver),
            'choices' => $choices,
        ]));
    }

    /**
     * The title for an agent on the driver, which names the next start for one that takes no other window while it runs.
     *
     * @param  class-string<Driver>  $driver
     * @return string
     */
    private static function titleFor(string $driver): string
    {
        $waitsForStart = is_a($driver, TerminalDriver::class, true) && $driver::compactWindowLine(0)->isEmpty();

        if ($waitsForStart) {
            return __('chat.agent_compaction.title_next_start');
        }

        return __('chat.agent_compaction.title');
    }

    /**
     * The choice that has the agent compact its context after the window, in tokens. The current one says so when it
     * stands in for a chosen size that is too large for the model.
     */
    private static function choiceOf(
        AgentContract $agent,
        int $current,
        ContextSize $inherited,
        int $window,
    ): ReaderChoiceData {
        $isCurrent = $window === $current;

        $label = match (true) {
            $window === 0 => self::unchosenLabelOf($agent, $inherited),
            $isCurrent && $agent->compactWindow > $window => self::cappedLabelOf($agent, $window),
            default => __('chat.agent_compaction.window', ['size' => self::sizeOf($window)]),
        };

        $action = PageActionData::ofCommand($label, UpdateAgentCommand::class, $agent->id, [
            'compactWindow' => $window,
        ]);

        return ReaderChoiceData::ofAction($action, $isCurrent);
    }

    /**
     * The words of the choice that leaves the size to the main agent above, or to the driver when there is none.
     */
    private static function unchosenLabelOf(AgentContract $agent, ContextSize $inherited): string
    {
        if ($inherited->tokens === 0) {
            return __('chat.agent_compaction.auto');
        }

        if ($inherited->isCapped()) {
            return self::cappedLabelOf($agent, $inherited->tokens);
        }

        return __('chat.agent_compaction.of_main_agent', ['size' => self::sizeOf($inherited->tokens)]);
    }

    /**
     * The words that say the model of the agent takes no more than the window.
     */
    private static function cappedLabelOf(AgentContract $agent, int $window): string
    {
        return __('chat.agent_compaction.largest', [
            'size' => self::sizeOf($window),
            'model' => $agent->model->label(),
        ]);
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
