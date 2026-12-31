<?php

declare(strict_types=1);

namespace Domain\Automation\Examples;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Examples\ExampleId;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Data\AutomationHistoryData;
use Domain\Automation\Data\AutomationListItemData;
use Domain\Automation\Data\AutomationRunItemData;
use Domain\Automation\Data\ChatAutomationData;
use Domain\Automation\Data\ChatAutomationTriggerData;
use Domain\Automation\Data\CheckDisplayData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;

/**
 * A made-up automation of the example of the automations page.
 */
final class ExampleAutomation extends JournalDto
{
    /**
     * @param  string  $key  of its texts and its address
     * @param  int  $number
     * @param  ChatAutomationTriggerData  $trigger
     * @param  string  $listedWhen  what it waits for, as its row says it
     * @param  string  $shownWhen  what it waits for, as its page says it
     * @param  Icon  $icon
     * @param  string  $actionKey
     * @param  string  $actionLabel
     * @param  string  $doneLabel  how a run that went well is called
     * @param  AutomationStatus  $status
     * @param  Option<string>  $nextAt
     * @param  Option<CheckDisplayData>  $check
     * @param  list<ExampleRun>  $runs  the newest first
     */
    public function __construct(
        public readonly string $key,
        public readonly int $number,
        public readonly ChatAutomationTriggerData $trigger,
        public readonly string $listedWhen,
        public readonly string $shownWhen,
        public readonly Icon $icon,
        public readonly string $actionKey,
        public readonly string $actionLabel,
        public readonly string $doneLabel,
        public readonly AutomationStatus $status = AutomationStatus::On,
        public readonly Option $nextAt = new None(),
        public readonly Option $check = new None(),
        public readonly array $runs = [],
    ) {}

    /**
     * Its id, which no automation of the journal can have.
     */
    public function id(): string
    {
        return ExampleId::of($this->key);
    }

    /**
     * Its name.
     */
    public function title(): string
    {
        return __("automation.example_page.{$this->key}.title");
    }

    /**
     * What it says or asks for.
     */
    public function text(): string
    {
        return __("automation.example_page.{$this->key}.text");
    }

    /**
     * The action that deletes it.
     */
    public function delete(): PageActionData
    {
        return PageActionData::deleteThrough(
            DeleteAutomationCommand::class,
            $this->id(),
            __('automation.chat.delete_question', ['title' => $this->title()]),
            __('automation.chat.deleted'),
        );
    }

    /**
     * The automation as an item of the list, in the section with the key.
     */
    public function toItem(string $section): AutomationListItemData
    {
        $item = AutomationListItemData::from([
            'key' => $this->id(),
            'label' => $this->title(),
            'when' => $this->listedWhen,
            'what' => $this->actionLabel,
            'icon' => $this->icon,
            'section' => $section,
        ]);

        if (! $this->isOn()) {
            return $item->asPaused($this->status->label());
        }

        foreach ($this->check as $check) {
            return $item->withState($check->label)->withMoment($check->at);
        }

        return $item->withMoment($this->nextAt);
    }

    /**
     * The automation as its reader shows it, opened at the address.
     */
    public function toData(string $href): ChatAutomationData
    {
        $text = new Some($this->text());

        return ChatAutomationData::from([
            'id' => $this->id(),
            'number' => $this->number,
            'title' => $this->title(),
            'status' => $this->status->label(),
            'isOn' => $this->isOn(),
            'needsSomeone' => false,
            'nextAt' => $this->nextAt,
            'trigger' => $this->trigger,
            'when' => $this->shownWhen,
            'actionKey' => $this->actionKey,
            'actionLabel' => $this->actionLabel,
            'text' => $text,
            'version' => 1,
            'limit' => Limit::None,
            'historyVersion' => 0,
            'updateHref' => ReaderActionAddress::of(UpdateAutomationCommand::class, $this->id()),
            'href' => $href,
            'switch' => $this->switch(),
            'delete' => $this->delete(),
            'restricted' => false,
            'hasReview' => false,
            'actionInput' => ['text' => $this->text()],
            'check' => $this->check,
        ]);
    }

    /**
     * Its runs, and the action that runs it now.
     */
    public function toHistory(): AutomationHistoryData
    {
        return AutomationHistoryData::from([
            'runs' => array_map(
                fn (ExampleRun $run): AutomationRunItemData => $run->toItem($this->doneLabel),
                $this->runs,
            ),
            'runNow' => Option::when($this->check->isEmpty(), $this->runNow(...)),
        ]);
    }

    /**
     * The action that turns it on or off.
     */
    private function switch(): PageActionData
    {
        $label = $this->isOn() ? __('automation.chat.turn_off') : __('automation.chat.turn_on');

        return PageActionData::ofCommand($label, SwitchAutomationCommand::class, $this->id());
    }

    /**
     * The action that runs it now.
     */
    private function runNow(): PageActionData
    {
        return PageActionData::ofCommand(__('automation.run.now'), RunAutomationNowCommand::class, $this->id());
    }

    /**
     * Whether it runs by itself.
     */
    private function isOn(): bool
    {
        return $this->status->is(AutomationStatus::On);
    }
}
