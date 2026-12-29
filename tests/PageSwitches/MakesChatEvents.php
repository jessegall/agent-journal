<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Some;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\SwitchAutomationData;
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
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Commands\RenameIntegrationAccount\RenameIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\RenameIntegrationAccountData;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Dto\RepositoryAddress;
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
     * The first message the agent of the chat writes to another agent, which is at work in the inbox of the two.
     *
     * @return Generator<int, string>
     */
    private function messageBoxEvents(PageEvent $event): Generator
    {
        $agent = $this->agentIn($this->chatOf($event));
        $other = $this->agentActor();
        $agentsId = $this->openInbox('Between agents', [$agent, $other])->id;

        $this->startChatRun($other, $agentsId, Str::random());
        $this->asActor($agent, fn () => $this->inboxes()->send($agentsId, 'Look at the socket.'));

        yield 'an agent writes to another one';
    }

    /**
     * Messages written by the user and the agent, answered and read.
     *
     * @return Generator<int, string>
     */
    private function messageEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);

        $question = $this->inboxes()->send($chatId, 'Did it pass?');

        yield 'a user writes';

        $agent = $this->agentIn($chatId);

        foreach ($this->inboxes()->findMessages(MessageFilters::inInbox($chatId)->unreadBy($agent)) as $message) {
            $this->asActor($agent, fn () => $this->dispatch(new ReadMessageCommand($chatId, $message->id)));
        }

        yield 'an agent reads it';

        $questionId = new Some($question->id);
        $reply = $this->asActor($agent, fn () => $this->inboxes()->send($chatId, 'It did.', $questionId));

        yield 'an agent answers';

        $this->dispatch(new ReadMessageCommand($chatId, $reply->id));

        yield 'a user reads the answer';

        $this->inboxes()->send($chatId, 'Go on with the next.');

        yield 'a user writes again';
    }

    /**
     * A message of a user, and an answer to it that is deleted before anybody read it.
     *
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
     * @return Generator<int, string>
     */
    private function uploadEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $data = CreateMessageData::new('Look at this.', files: [UploadedFile::fake()->create('plan.txt', 1)]);
        $message = $this->dispatch(new CreateMessageCommand($chatId, $data));

        yield 'a user sends a file';

        $this->dispatch(new DeleteMessageCommand($chatId, $message->id));

        yield 'a user deletes it';
    }

    /**
     * A pinned message that is changed and deleted, and an answer to it that is changed before anybody read it.
     *
     * @return Generator<int, string>
     */
    private function messageContentEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $question = $this->inboxes()->send($chatId, 'Did it pass?');
        $pin = CreateChatPinData::new('The question', "message:{$question->id}");

        $this->dispatch(new CreateChatPinCommand($chatId, $pin));

        yield 'a message is pinned';

        $this->dispatch(new UpdateMessageCommand($chatId, $question->id, UpdateMessageData::new('Did they pass?')));

        yield 'a message is changed';

        $questionId = new Some($question->id);

        $this->asActor($this->agentIn($chatId), function () use ($chatId, $questionId): void {
            $reply = $this->inboxes()->send($chatId, 'They did.', $questionId);

            $this->dispatch(new UpdateMessageCommand($chatId, $reply->id, UpdateMessageData::new('They did not.')));
        });

        yield 'an agent changes an answer nobody read yet';

        $this->inboxes()->deleteMessage($chatId, $question->id);

        yield 'a message is deleted';
    }

    /**
     * A reaction to a message, given and taken back.
     *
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
     * What an agent writes of its work in the chat.
     *
     * @return Generator<int, string>
     */
    private function chatMarkEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $data = CreateChatMarkData::new(ChatMarkType::Working, 'Reads the log');

        $mark = $this->asActor($this->agentIn($chatId), fn () => $this->dispatch(new CreateChatMarkCommand($chatId, $data)));

        yield 'an agent says what it does';

        $this->dispatch(new DeleteChatMarkCommand($mark->id));

        yield 'what it did is taken away';

        yield from $this->startedAgentEvents($event);

        $this->conversationOfAgents($chatId);

        yield 'agents write each other';

    }

    /**
     * A step of an agent, taken and then finished.
     *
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
     * @return Generator<int, string>
     */
    private function chatPinEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $data = CreateChatPinData::new('The design is ready', 'https://example.com/design');
        $pin = $this->dispatch(new CreateChatPinCommand($chatId, $data));

        yield 'a link is pinned';

        $this->dispatch(new DeleteChatPinCommand($chatId, $pin->id));

        yield 'a pin is closed';
    }

    /**
     * A chat the user keeps in front.
     *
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
     * @return Generator<int, string>
     */
    private function dockItemEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        // A question is docked by the agent that asks it.
        $listed = $event->listedType();
        $data = CreateDockItemData::new($this->recordOfType($listed === 'question' ? 'task' : $listed));
        $card = $this->dispatch(new CreateDockItemCommand($chatId, $data));

        yield 'a record is docked';

        $this->dispatch(new UndockItemCommand($chatId, $card->id, UndockItemData::new($card->version)));

        yield 'a card is closed';

        $this->asActor($this->agentIn($chatId), function () use ($chatId): void {
            $this->workInRun($this->current()->actor(), $chatId);

            $question = CreateDockItemData::new($this->recordOfType('question'));

            $this->dispatch(new CreateDockItemCommand($chatId, $question));
        });

        yield 'a question is docked';
    }

    /**
     * An automation of a chat, made, switched off and deleted.
     *
     * @return Generator<int, string>
     */
    private function automationEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $action = new ChosenActionData('chat.send_message', ['text' => 'Summary']);
        $data = CreateAutomationData::new('Watch', "inbox:{$chatId}", SaidTriggerData::word('Ready'), $action);
        $automation = $this->dispatch(new CreateAutomationCommand($data));

        yield 'an automation is made';

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(false, $automation->version)));

        yield 'an automation is switched off';

        $this->dispatch(new DeleteAutomationCommand($automation->id));

        yield 'an automation is deleted';
    }

    /**
     * An account at a service, made and given another name.
     *
     * @return Generator<int, string>
     */
    private function integrationAccountEvents(): Generator
    {
        $account = $this->githubAccount();

        yield 'an account of a service is made';

        $this->dispatch(new RenameIntegrationAccountCommand($account, RenameIntegrationAccountData::new('Work')));

        yield 'an account of a service gets another name';
    }

    /**
     * A repository an agent needs, which the user is asked for.
     *
     * @return Generator<int, string>
     */
    private function repositoryRequestEvents(PageEvent $event): Generator
    {
        $chatId = $this->chatOf($event);
        $this->fakeGithub();

        $accountId = $this->connectedAccount($this->viewer())->id;

        yield 'an account of a service is made';

        $address = RepositoryAddress::on('github.com', 'octo-test/hello')->get();
        $data = RequestedRepositoryData::waiting($address, true);

        $this->asActor(
            $this->agentIn($chatId),
            fn () => $this->dispatch(new CreateRepositoryRequestCommand($accountId, $chatId, $data)),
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
}
