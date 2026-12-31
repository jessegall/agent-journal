<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\AppEnvironment;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use Domain\Core\Agents\Commands\SwitchAgentAbilities\SwitchAgentAbilitiesCommand;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentStartLock;
use Domain\Core\Agents\Contracts\AgentSetting;
use Domain\Core\Agents\Contracts\AgentStartSetting;
use Domain\Core\Agents\Data\AgentSwitchesData;
use Override;

/**
 * Builds the switches of an agent, with what other domains add to them.
 */
final readonly class AgentSwitchReader implements Contracts\AgentSwitchReader
{
    public function __construct(private Journal $journal, private AppEnvironment $environment) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function switchesOf(AgentContract $agent): Option
    {
        if ($agent->isNative) {
            return new None();
        }

        $lock = $this->lockOf($agent);
        $isStarting = $lock->isEmpty() && $agent->startsAgents;
        $whileStarting = [];

        foreach ($this->journal->extensions()->implementing(AgentStartSetting::class)->make() as $extension) {
            $whileStarting[] = $extension->settingOf($agent);
        }

        $starting = self::startingOf($agent, $isStarting, $lock);
        $apart = $this->apart($agent);

        return new Some(new AgentSwitchesData($starting, $whileStarting, $isStarting, $apart));
    }

    /**
     * The switch for hearing of new errors of the journal.
     */
    private static function journalErrorsOf(AgentContract $agent): ReaderSettingData
    {
        $choices = [];

        foreach ([true, false] as $isOn) {
            $label = $isOn ? __('agents.switches.errors_on') : __('agents.switches.errors_off');

            $action = PageActionData::ofCommand($label, SwitchAgentAbilitiesCommand::class, $agent->id, [
                'hearsJournalErrors' => (int) $isOn,
            ]);

            $choices[] = ReaderChoiceData::ofAction($action, $isOn === $agent->hearsJournalErrors);
        }

        return ReaderSettingData::from([
            'title' => __('agents.switches.errors'),
            'choices' => $choices,
            'isSwitch' => true,
        ]);
    }

    /**
     * What keeps the agent from starting agents; none when only its switch decides.
     *
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    private function lockOf(AgentContract $agent): Option
    {
        foreach ($this->journal->extensions()->implementing(AgentStartLock::class)->make() as $lock) {
            $reason = $lock->reasonFor($agent);

            if ($reason->isDefined()) {
                return $reason;
            }
        }

        return new None();
    }

    /**
     * The switch for starting agents, held off with the reason when something else forbids it.
     *
     * @param  AgentContract  $agent
     * @param  bool  $isStarting
     * @param  Option<string>  $lock
     * @return ReaderSettingData
     */
    private static function startingOf(AgentContract $agent, bool $isStarting, Option $lock): ReaderSettingData
    {
        $choices = [];

        foreach ([true, false] as $isOn) {
            $label = $isOn ? __('agents.switches.starts_on') : __('agents.switches.starts_off');

            $action = PageActionData::ofCommand($label, SwitchAgentAbilitiesCommand::class, $agent->id, [
                'startsAgents' => (int) $isOn,
            ]);

            $choices[] = ReaderChoiceData::ofAction($action, $isOn === $isStarting);
        }

        return ReaderSettingData::from([
            'title' => __('agents.switches.starts'),
            'choices' => $choices,
            'isSwitch' => true,
            'lockedBy' => $lock,
        ]);
    }

    /**
     * The errors of the journal, shown in development only.
     *
     * @param  AgentContract  $agent
     * @return list<ReaderSettingData>
     */
    private function apart(AgentContract $agent): array
    {
        $added = [];

        foreach ($this->journal->extensions()->implementing(AgentSetting::class)->make() as $extension) {
            $added = [...$added, ...$extension->settingOf($agent)];
        }

        if (! $this->environment->isDevelopment()) {
            return $added;
        }

        return [...$added, self::journalErrorsOf($agent)];
    }
}
