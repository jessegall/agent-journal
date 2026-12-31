<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentSetting;
use Domain\Terminals\Commands\SwitchWorkWithoutTerminal\SwitchWorkWithoutTerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * The switch of an agent that runs in a terminal for whether it works while that terminal is closed.
 */
final readonly class WorkWithoutTerminalSetting implements AgentSetting
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingOf(AgentContract $agent): Option
    {
        foreach (TerminalChat::query()->forAgent($agent->actorId)->option() as $chat) {
            if ($chat->has_terminal_window && $chat->parent_actor_id->isEmpty()) {
                return new Some(self::settingFor($chat));
            }
        }

        return new None();
    }

    /**
     * The switch of the chat, the choice that turns it on first.
     */
    private static function settingFor(TerminalChat $chat): ReaderSettingData
    {
        $choices = [];

        foreach ([true, false] as $isOn) {
            $label = $isOn ? __('terminals.work_without.on') : __('terminals.work_without.off');

            $action = PageActionData::ofCommand($label, SwitchWorkWithoutTerminalCommand::class, $chat->id, [
                'isOn' => (int) $isOn,
            ]);

            $choices[] = ReaderChoiceData::ofAction($action, $isOn === $chat->works_without_terminal);
        }

        return ReaderSettingData::from([
            'title' => __('terminals.work_without.title'),
            'choices' => $choices,
            'isSwitch' => true,
        ]);
    }
}
