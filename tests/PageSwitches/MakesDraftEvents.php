<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\ChangeAutomationDraft\ChangeAutomationDraftCommand;
use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
use Domain\Automation\Commands\HandAutomationDraft\HandAutomationDraftCommand;
use Domain\Automation\Commands\MoveAutomationDraft\MoveAutomationDraftCommand;
use Domain\Automation\Commands\RunAutomationDraft\RunAutomationDraftCommand;
use Domain\Automation\Commands\TurnOnAutomationDraft\TurnOnAutomationDraftCommand;
use Domain\Automation\Data\ChangeAutomationDraftData;
use Domain\Automation\Data\HandAutomationDraftData;
use Domain\Automation\Data\MoveAutomationDraftData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Generator;

/**
 * Makes what happens to a draft of an automation happen.
 */
trait MakesDraftEvents
{
    /**
     * A draft that is filled in, moved, handed over, tried and turned on, and another that is deleted.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function automationDraftEvents(PageEvent $event): Generator
    {
        $draftId = $event->idOf('draft')->getOrCall($this->automationDraft(...));

        yield 'a draft is made';

        $fields = [
            'title' => 'Another watch',
            'trigger' => [
                'type' => 'time',
                'localTime' => now()->addMonth()->format('Y-m-d\TH:i'),
                'timezone' => 'Europe/Amsterdam',
            ],
            'action' => [
                'key' => 'chat.send_message',
                'input' => ['text' => 'Good morning'],
            ],
        ];

        $this->dispatch(new ChangeAutomationDraftCommand($draftId, ChangeAutomationDraftData::new($fields)));

        yield 'a draft is filled in';

        $this->dispatch(new HandAutomationDraftCommand($draftId, HandAutomationDraftData::new('Europe/London')));

        yield 'a draft is handed to the agent';

        $agent = $this->agentOn($this->codexAccount("Mover {$this->made}"));
        $chat = $this->openInbox("Moved {$this->made}", [$this->viewer(), $agent]);
        $place = RecordReference::to(Inbox::class, $chat->id)->toText();

        $this->dispatch(new MoveAutomationDraftCommand($draftId, MoveAutomationDraftData::new($place)));

        yield 'a draft is moved';

        $version = AutomationDraft::query()->findOrFail($draftId)->version;

        $this->dispatch(new RunAutomationDraftCommand($draftId, $version, RunNowData::new('try-it')));

        yield 'a draft is tried';

        $this->dispatch(new DeleteAutomationDraftCommand($this->automationDraft()));

        yield 'another draft is deleted';

        // One that was just tried still runs, so another is turned on.
        $triedDraftId = $this->automationDraft();

        $this->dispatch(new ChangeAutomationDraftCommand($triedDraftId, ChangeAutomationDraftData::new($fields)));

        yield 'another draft is filled in';

        $version = AutomationDraft::query()->findOrFail($triedDraftId)->version;

        $this->dispatch(new TurnOnAutomationDraftCommand($triedDraftId, $version));

        yield 'a draft is turned on';
    }

    /**
     * A chat that holds drafts is deleted, which takes them along.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function automationDraftsEvents(PageEvent $event): Generator
    {
        $draftId = $event->idOf('draft')->getOrCall($this->automationDraft(...));
        $agent = $this->agentOn($this->codexAccount("Keeper {$this->made}"));
        $chat = $this->openInbox("Drafts {$this->made}", [$this->viewer(), $agent]);
        $place = RecordReference::to(Inbox::class, $chat->id)->toText();

        $this->dispatch(new MoveAutomationDraftCommand($draftId, MoveAutomationDraftData::new($place)));

        yield 'a draft is moved to a new chat';

        $this->dispatch(new DeleteInboxCommand($chat->id));

        yield 'the chat of a draft is deleted';
    }
}
