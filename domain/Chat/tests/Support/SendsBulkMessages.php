<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Mcp\Tools\CreateManyMessagesTool;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

/**
 * Sends one message to several agents as the agent of a chat, to agents it started and to others.
 */
trait SendsBulkMessages
{
    use SeedsAccounts;
    use SeedsInbox;

    private const string BODY = 'The **main** branch moved: merge it.';

    private Actor $user;

    private AgentResource $sender;

    private string $chatId;

    private string $accountId;

    /**
     * The chat of a new user with the agent that sends the messages.
     */
    private function openSenderChat(): void
    {
        $this->openSenderChatOf($this->actor());
    }

    /**
     * The chat of the user, who is signed in, with the agent that sends the messages.
     */
    private function openSenderChatOf(Actor $user): void
    {
        $this->user = $user;
        $this->accountId = $this->codexAccount('Agents');
        $this->sender = $this->agentOn($this->accountId);
        $this->chatId = $this->openInbox('Bike shop', [$this->user, $this->sender])->id;
    }

    /**
     * An agent the sender started for its chat, with the inbox of the two.
     *
     * @return array{AgentResource, string}
     */
    private function startedChild(): array
    {
        $child = $this->agentOn($this->accountId);
        $inboxId = $this->openInbox('Texts', [$this->sender, $child])->id;
        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of($this->chatId), $digest, $digest);
        $assign = new AssignAgentCommand($this->sender->id, $child->id, $inboxId, 'Write the texts.', $data);

        $this->asActor($this->sender, fn (): mixed => $this->dispatch($assign));

        return [$child, $inboxId];
    }

    /**
     * An agent somebody else works with.
     */
    private function otherAgent(): AgentResource
    {
        return $this->agentOn($this->accountId);
    }

    /**
     * Sends the text to the agents in one call.
     *
     * @param  list<AgentResource>  $receivers
     * @param  string  $body
     */
    private function sendToAll(array $receivers, string $body = self::BODY): void
    {
        $this->travel(1)->seconds();

        $call = [
            'to' => array_column($receivers, 'id'),
            'body' => $body,
        ];

        $this->asActor(
            $this->sender,
            static fn () => JournalServer::tool(CreateManyMessagesTool::class, $call)
                ->assertHasNoErrors()
                ->assertSee('"leftOut":[]'),
        );
    }

    /**
     * Writes the text as the actor in the inbox it shares with the sender.
     */
    private function answerAs(Actor $writer, string $inboxId, string $text, string $messageId): void
    {
        $this->travel(1)->seconds();

        $answered = new Some($messageId);

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->send($inboxId, $text, $answered));
    }

    /**
     * Reads everything in the inbox as the actor.
     */
    private function readAs(Actor $reader, string $inboxId, string $messageId): void
    {
        $this->asActor($reader, fn () => $this->domain(InboxesApi::class)->read([$inboxId], [$messageId => 1]));
    }

    /**
     * What the user sees in the chat of the sender, without the starts of its agents.
     *
     * @return list<array<string, mixed>>
     */
    private function entriesInChat(): array
    {
        $entries = $this->get(route('chats.show', $this->chatId))->inertiaProps('entries.items');

        $isStart = static fn (array $entry): bool => ($entry['message']['type'] ?? null) === 'job';

        return array_values(array_filter($entries, static fn (array $entry): bool => ! $isStart($entry)));
    }
}
