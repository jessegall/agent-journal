<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\Some;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Models\Automation;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Commands\NoteProviderRead\NoteProviderReadCommand;
use Domain\Integrations\Commands\RenameIntegrationAccount\RenameIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\RenameIntegrationAccountData;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Generator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Makes what happens in a chat happen.
 */
trait MakesChatEvents
{
    use SeedsIntegrations;

    /**
     * The chats, by a bus of this moment: each visit of a page forgets the one before it.
     */
    private function inboxes(): InboxesApi
    {
        return $this->domain(InboxesApi::class);
    }

    /**
     * Messages written by the user and the agent, answered and read.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function messageEvents(PageEvent $event): Generator
    {
        $inboxId = $this->chatOf($event);

        $question = $this->inboxes()->send($inboxId, 'Did it pass?');

        yield 'a user writes';

        $agent = $this->agentIn($inboxId);

        foreach ($this->inboxes()->findMessages(MessageFilters::inInbox($inboxId)->unreadBy($agent)) as $message) {
            $this->asActor($agent, fn () => $this->dispatch(new ReadMessageCommand($inboxId, $message->id)));
        }

        yield 'an agent reads it';

        $questionId = new Some($question->id);
        $reply = $this->asActor($agent, fn () => $this->inboxes()->send($inboxId, 'It did.', $questionId));

        yield 'an agent answers';

        $this->dispatch(new ReadMessageCommand($inboxId, $reply->id));

        yield 'a user reads the answer';

        $this->inboxes()->send($inboxId, 'Go on with the next.');

        yield 'a user writes again';
    }

    /**
     * A message of a user, and an answer to it that is deleted before anybody read it.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function messageLineEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $question = $this->inboxes()->send($chatId, 'Did it pass?');

        yield 'a user writes';

        $questionId = new Some($question->id);

        $answer = $this->asActor(
            $this->agentIn($chatId),
            fn () => $this->inboxes()->send($chatId, 'It did.', $questionId),
        );

        yield 'an agent answers';

        $this->inboxes()->deleteMessage($chatId, $answer->id);

        yield 'an answer nobody read is deleted';
    }

    /**
     * A file that is sent in the chat and deleted with its message.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function uploadEvents(PageEvent $event): Generator
    {
        $inboxId = $this->chatOf($event);
        $data = CreateMessageData::new('Look at this.', files: [UploadedFile::fake()->create('plan.txt', 1)]);
        $message = $this->dispatch(new CreateMessageCommand($inboxId, $data));

        yield 'a user sends a file';

        $this->dispatch(new DeleteMessageCommand($inboxId, $message->id));

        yield 'a user deletes it';
    }

    /**
     * A pinned message that is changed and deleted, and an answer to it that is changed before anybody read it.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function messageContentEvents(PageEvent $event): Generator
    {
        $inboxId = $this->chatOf($event);
        $question = $this->inboxes()->send($inboxId, 'Did it pass?');
        $data = CreateChatPinData::new('The question', "message:{$question->id}");

        $this->dispatch(new CreateChatPinCommand($inboxId, $data));

        yield 'a message is pinned';

        $this->dispatch(new UpdateMessageCommand($inboxId, $question->id, UpdateMessageData::new('Did they pass?')));

        yield 'a message is changed';

        $questionId = new Some($question->id);

        $this->asActor($this->agentIn($inboxId), function () use ($inboxId, $questionId): void {
            $reply = $this->inboxes()->send($inboxId, 'They did.', $questionId);

            $this->dispatch(new UpdateMessageCommand($inboxId, $reply->id, UpdateMessageData::new('They did not.')));
        });

        yield 'an agent changes an answer nobody read yet';

        $this->inboxes()->deleteMessage($inboxId, $question->id);

        yield 'a message is deleted';
    }

    /**
     * A reaction to a message, given and taken back.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function reactionEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $message = $this->inboxes()->send($chatId, 'Done?');

        yield 'a user writes';

        $this->inboxes()->addReaction($chatId, $message->id, Reaction::cases()[0]);

        yield 'a user reacts';
    }

    /**
     * A chat that gets another name and other members.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function inboxEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $accountId = $this->codexAccount("Member {$this->made}");
        $member = $this->agentOn($accountId);

        $this->useAccount($accountId);

        yield 'another agent is made';

        $this->inboxes()->rename($chatId, 'Another name');

        yield 'a chat gets another name';

        $this->inboxes()->addMember($chatId, $member->actorId());

        yield 'a member comes in';

        $this->inboxes()->removeMember($chatId, $member->actorId());

        yield 'a member leaves';

        $newId = $this->openInbox('New', [$this->viewer(), $member])->id;

        yield 'a chat is made';

        $this->inboxes()->open($newId);

        yield 'a chat is opened';
    }

    /**
     * A member that comes into a chat and leaves it: the actor of the event in a chat of its own, or else another agent in
     * the chat of the page.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function inboxMembershipEvents(PageEvent $event): Generator
    {
        $member = $this->agentOn($this->codexAccount("Member {$this->made}"));
        $memberId = $event->actorId()->getOrElse($member->actorId());

        $chatId = $event->actorId()
            ->map(fn (): string => $this->openInbox('New', [$this->viewer(), $member])->id)
            ->getOrCall(fn (): string => $this->chatOf($event));

        $this->inboxes()->addMember($chatId, $memberId);

        yield 'a member comes in';

        $this->inboxes()->removeMember($chatId, $memberId);

        yield 'a member leaves';
    }

    /**
     * The chat goes in the archive and comes out of it.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function archiveEvents(PageEvent $event): Generator
    {
        $inboxId = $this->chatOf($event);

        $this->dispatch(new ArchiveInboxCommand($inboxId));

        yield 'a chat is archived';

        $this->dispatch(new UnarchiveInboxCommand($inboxId));

        yield 'a chat comes back from the archive';
    }

    /**
     * What an agent writes of its work in the chat.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function chatMarkEvents(PageEvent $event): Generator
    {
        $inboxId = $this->chatOf($event);
        $data = CreateChatMarkData::new(ChatMarkType::Working, 'Reads the log');

        $mark = $this->asActor($this->agentIn($inboxId), fn () => $this->dispatch(new CreateChatMarkCommand($inboxId, $data)));

        yield 'an agent says what it does';

        $this->dispatch(new DeleteChatMarkCommand($mark->id));

        yield 'what it did is taken away';

        yield from $this->startedAgentEvents($event);

        $this->conversationOfAgents($inboxId);

        yield 'agents write each other';

    }

    /**
     * A step of an agent, taken and then finished.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function chatStepEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);

        $runId = $this->runIn($chatId, $this->agentIn($chatId), Str::random());

        yield 'a run starts';

        $this->play($runId, 'claude', 'shell command');

        yield 'an agent runs a command';

        $this->useTool($runId, 'mcp__journal__tasks_index', ToolType::Journal);

        yield 'an agent uses a tool of the journal';
    }

    /**
     * A pin at the top of a chat, made and closed.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function chatPinEvents(PageEvent $event): Generator
    {
        $inboxId = $this->chatOf($event);
        $data = CreateChatPinData::new('The design is ready', 'https://example.com/design');
        $pin = $this->dispatch(new CreateChatPinCommand($inboxId, $data));

        yield 'a link is pinned';

        $this->dispatch(new DeleteChatPinCommand($inboxId, $pin->id));

        yield 'a pin is closed';
    }

    /**
     * A chat the user keeps in front.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function chatPreferenceEvents(PageEvent $event): Generator
    {
        $this->dispatch(new PinChatCommand($this->chatOf($event)));

        yield 'a chat is pinned';
    }

    /**
     * A card above the message box, docked and closed.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function dockItemEvents(PageEvent $event): Generator
    {
        $inboxId = $this->chatOf($event);

        $record = match ($event->listedType()) {
            // A question is docked by the agent that asks it.
            'question' => $this->recordOfType('task'),
            'plan' => "plan:{$this->planOf($event)}",
            default => $this->recordOfType($event->listedType()),
        };

        $data = CreateDockItemData::new($record);
        $card = $this->dispatch(new CreateDockItemCommand($inboxId, $data));

        yield 'a record is docked';

        $this->dispatch(new UndockItemCommand($inboxId, $card->id, UndockItemData::new($card->version)));

        yield 'a card is closed';

        $this->asActor($this->agentIn($inboxId), function () use ($inboxId): void {
            $this->workInRun($this->current()->actor(), $inboxId);

            $questionData = CreateDockItemData::new($this->recordOfType('question'));

            $this->dispatch(new CreateDockItemCommand($inboxId, $questionData));
        });

        yield 'a question is docked';
    }

    /**
     * An automation of a chat, made, switched off and deleted.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function automationEvents(PageEvent $event): Generator
    {
        $shown = $event->idOf('automation');
        $automationId = $shown->getOrCall(fn (): string => $this->automationIn($this->chatOf($event)));

        yield 'an automation is made';

        $version = Automation::query()->findOrFail($automationId)->version;

        $this->dispatch(new SwitchAutomationCommand($automationId, SwitchAutomationData::new(false, $version)));

        yield 'an automation is switched off';

        $version = Automation::query()->findOrFail($automationId)->version;

        $data = UpdateAutomationData::new(
            'Another watch',
            SaidTriggerData::word('Done'),
            new ChosenActionData('chat.send_message', ['text' => 'Another summary']),
            $version,
        );

        $this->dispatch(new UpdateAutomationCommand($automationId, $data));

        yield 'an automation is changed';

        $version = Automation::query()->findOrFail($automationId)->version;

        $this->dispatch(new SwitchAutomationCommand($automationId, SwitchAutomationData::new(true, $version)));

        yield 'an automation is switched on';

        $this->dispatch(new RunAutomationNowCommand($automationId, RunNowData::new("now-{$this->made}")));

        yield 'an automation is run';

        // The page of an automation is gone once that one is deleted.
        if ($shown->isDefined()) {
            return;
        }

        $this->dispatch(new DeleteAutomationCommand($automationId));

        yield 'an automation is deleted';
    }

    /**
     * A new automation of the chat, by its id.
     */
    private function automationIn(string $chatId): string
    {
        $action = new ChosenActionData('chat.send_message', ['text' => 'Summary']);
        $data = CreateAutomationData::new('Watch', "inbox:{$chatId}", SaidTriggerData::word('Ready'), $action);

        return $this->dispatch(new CreateAutomationCommand($data))->id;
    }

    /**
     * An account at a service, made and given another name.
     *
     * @return Generator<int, string>
     */
    private function integrationAccountEvents(): Generator
    {
        $accountId = $this->githubAccount();

        yield 'an account of a service is made';

        $this->dispatch(new RenameIntegrationAccountCommand($accountId, RenameIntegrationAccountData::new('Work')));

        yield 'an account of a service gets another name';
    }

    /**
     * A read at the service of an account that ended.
     *
     * @return Generator<int, string>
     */
    private function providerReadEvents(): Generator
    {
        $accountId = $this->githubAccount();

        yield 'an account of a service is made';

        $this->dispatch(new NoteProviderReadCommand($accountId));

        yield 'what was read at a service arrives';
    }

    /**
     * A repository an agent needs, which the user is asked for.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function repositoryRequestEvents(PageEvent $event): Generator
    {
        $inboxId = $this->chatOf($event);

        $this->fakeGithub();

        $accountId = $this->connectedAccount($this->viewer())->id;

        yield 'an account of a service is made';

        $address = RepositoryAddress::on('github.com', 'octo-test/hello')->get();
        $repository = RequestedRepositoryData::waiting($address, true);

        $this->asActor(
            $this->agentIn($inboxId),
            fn () => $this->dispatch(new CreateRepositoryRequestCommand($accountId, $inboxId, $repository)),
        );

        yield 'an agent asks for a repository';
    }

    /**
     * An account at GitHub, by its id.
     */
    private function githubAccount(): string
    {
        $data = CreateIntegrationAccountData::new(IntegrationManifestData::GITHUB);

        return $this->dispatch(new CreateIntegrationAccountCommand($data))->id;
    }

    /**
     * The chat gets another name.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function renameEvents(PageEvent $event): Generator
    {
        $this->inboxes()->rename($this->chatOf($event), 'A new name');

        yield 'a chat gets a new name';
    }
}
