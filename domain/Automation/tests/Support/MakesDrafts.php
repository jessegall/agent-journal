<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\Commands\ChangeAutomationDraft\ChangeAutomationDraftCommand;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Commands\TurnOnAutomationDraft\TurnOnAutomationDraftCommand;
use Domain\Automation\Data\ChangeAutomationDraftData;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Chat\ChatDomain;

/**
 * Starts and changes drafts of automations as the acting actor.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
trait MakesDrafts
{
    /**
     * A new draft in the place with these fields.
     *
     * @param  string  $place
     * @param  array<string, mixed>  $fields
     * @return AutomationDraft
     */
    private function draftIn(string $place, array $fields = []): AutomationDraft
    {
        $created = $this->dispatch(new CreateAutomationDraftCommand(CreateAutomationDraftData::new($place, $fields)));

        return $this->storedDraft($created->id);
    }

    /**
     * The draft after the acting actor changed only these fields.
     *
     * @param  AutomationDraft  $draft
     * @param  array<string, mixed>  $fields
     * @return AutomationDraft
     */
    private function changed(AutomationDraft $draft, array $fields): AutomationDraft
    {
        $this->dispatch(new ChangeAutomationDraftCommand($draft->id, ChangeAutomationDraftData::new($fields)));

        return $this->storedDraft($draft->id);
    }

    /**
     * The automation the draft became when the acting actor turned it on.
     */
    private function turnedOn(AutomationDraft $draft): Automation
    {
        $turnedOn = $this->dispatch(new TurnOnAutomationDraftCommand($draft->id, $draft->version));

        return Automation::query()->findOrFail($turnedOn->automationId);
    }

    /**
     * The draft as it is stored now.
     */
    private function storedDraft(string $draftId): AutomationDraft
    {
        return AutomationDraft::query()->findOrFail($draftId);
    }

    /**
     * Everything a draft of a message needs, at ten in the morning of the day the tests stand still on.
     *
     * @return array<string, mixed>
     */
    private static function completeFields(string $text = 'Good morning'): array
    {
        return [
            'trigger' => [
                'type' => 'time',
                'localTime' => '2027-02-01T10:00',
                'timezone' => 'Europe/Amsterdam',
            ],
            'action' => [
                'key' => 'chat.send_message',
                'input' => ['text' => $text],
            ],
        ];
    }

    /**
     * A complete draft of a command that is checked in the folder of a project.
     *
     * @return array<string, mixed>
     */
    private static function checkFields(string $target): array
    {
        return [
            ...self::completeFields('The tests fail'),
            'trigger' => [
                'type' => 'check',
                'target' => $target,
                'command' => 'composer test',
                'everyMinutes' => 30,
            ],
        ];
    }
}
