<?php

declare(strict_types=1);

namespace Domain\Questions\Http;

use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use Domain\Core\Agents\Commands\SwitchAgentAbilities\SwitchAgentAbilitiesCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentStartSetting;
use Override;

/**
 * Whether an agent answers the questions of the agents it started.
 */
final readonly class ChildQuestionsSetting implements AgentStartSetting
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingOf(AgentContract $agent): ReaderSettingData
    {
        $choices = [];

        foreach ([true, false] as $isOn) {
            $label = $isOn ? __('questions.switch.answers_on') : __('questions.switch.answers_off');

            $action = PageActionData::ofCommand($label, SwitchAgentAbilitiesCommand::class, $agent->id, [
                'answersChildQuestions' => (int) $isOn,
            ]);

            $choices[] = ReaderChoiceData::ofAction($action, $isOn === $agent->answersChildQuestions);
        }

        return ReaderSettingData::from([
            'title' => __('questions.switch.answers'),
            'choices' => $choices,
            'isSwitch' => true,
        ]);
    }
}
