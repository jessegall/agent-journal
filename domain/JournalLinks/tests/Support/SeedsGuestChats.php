<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\JournalLinks\Commands\TakeGuestRequest\TakeGuestRequestCommand;
use Domain\JournalLinks\Support\GuestChatCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

/**
 * A chat of a user and an agent with a joined guest link, and messages written in it.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsGuestChats
{
    use SeedsAccounts;
    use SeedsInbox;

    private const string HANDLE = 'hhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhhh';

    private const string SESSION = 'sssssssssssssssssssssssssssssssssssssssssss';

    private Actor $host;

    private Actor $agent;

    private string $inboxId;

    private function startGuestChat(): void
    {
        $this->host = $this->actor();
        $this->agent = $this->agentActor();
        $this->inboxId = $this->inboxWith($this->host, $this->agent)->id;
    }

    /**
     * A link of the chat that a guest joined after the message with the number, and the lease of its address.
     */
    #[WritesRecords('a link a guest joined, which no command of this step makes')]
    private function joinGuest(int $after = 0): void
    {
        DB::table('journal_guest_links')->insert([
            'id' => (string) Str::ulid(),
            'inbox_id' => $this->inboxId,
            'inviter_actor_id' => $this->host->actorId(),
            'handle' => self::HANDLE,
            'session_digest' => hash('sha256', self::SESSION),
            'minutes' => 60,
            'after_number' => $after,
            'joined_number' => $after,
            'host' => 'journal.example',
            'door' => 'direct',
            'join_by' => now()->addHour(),
            'joined_at' => now(),
            'ends_at' => now()->addHour(),
            'chat_slot' => 1,
            'journal_slot' => 1,
        ]);

        $this->app->make(GuestChatCache::class)->forget();

        DB::table('journal_guest_lease')->insert([
            'id' => 'journal',
            'host' => 'journal.example',
            'door' => 'direct',
            'viewer_build' => 'build',
            'leased_until' => now()->addMinute(),
        ]);
    }

    /**
     * A link of the chat that waits for a guest.
     */
    #[WritesRecords('an invitation, which no command of this step makes')]
    private function inviteGuest(bool $withEarlier = false): void
    {
        DB::table('journal_guest_links')->insert([
            'id' => (string) Str::ulid(),
            'inbox_id' => $this->inboxId,
            'inviter_actor_id' => $this->host->actorId(),
            'handle' => self::HANDLE,
            'invite_digest' => hash('sha256', 'invite'),
            'minutes' => 60,
            'with_earlier' => $withEarlier,
            'host' => 'journal.example',
            'door' => 'direct',
            'join_by' => now()->addHour(),
            'chat_slot' => 1,
            'journal_slot' => 1,
        ]);

        $this->app->make(GuestChatCache::class)->forget();
    }

    /**
     * A request of the session, as the guest program writes one.
     */
    #[WritesRecords('a request the guest program writes through its own function')]
    private function ask(string $type, string $session): string
    {
        $id = (string) Str::uuid();

        DB::table('journal_guest_requests')->insert([
            'id' => $id,
            'link_id' => DB::table('journal_guest_links')->sole()->id,
            'type' => $type,
            'session_digest' => hash('sha256', $session),
            'created_at' => now()->addSeconds(DB::table('journal_guest_requests')->count()),
        ]);

        return $id;
    }

    /**
     * Asks and lets the journal take the request.
     */
    private function take(string $type, string $session): void
    {
        $this->dispatch(new TakeGuestRequestCommand($this->ask($type, $session)));
    }

    /**
     * The message the user types on the page of the chat, with the guests the page shows unless told otherwise.
     *
     * @param  Option<list<string>>  $seen
     */
    private function typed(string $body, Option $seen = new None()): MessageHeader
    {
        $this->current()->actAs($this->host);

        $shown = $seen->getOrCall(static fn (): array => DB::table('journal_guest_links')->pluck('id')->all());
        $copy = new Some(MessageCopy::typedOnPage()->fromPage($shown));

        return $this->domain(InboxesApi::class)->send($this->inboxId, $body, copy: $copy);
    }

    /**
     * A guest who joins through a link of the chat, and so is among its members.
     */
    private function letGuestIn(): void
    {
        $this->inviteGuest();
        $this->take('join', 'first');
    }

    /**
     * Has the agent take the messages in a turn of its own and answer with its message tool, naming the first.
     */
    private function answered(string $body, MessageHeader $named, MessageHeader ...$alsoTaken): void
    {
        $prompt = JournalPrompt::of(__('agents.prompts.message_waiting'));
        $call = new HookCall('UserPromptSubmit', ['prompt' => $prompt], ToolType::Other);
        $inboxes = $this->domain(InboxesApi::class);
        $versions = array_column([$named, ...$alsoTaken], 'version', 'id');
        $arguments = ['to' => $this->inboxId, 'body' => $body, 'repliesToMessage' => $named->id];

        $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
        $this->asActor($this->agent, fn () => $inboxes->read([$this->inboxId], $versions));
        $this->asActor($this->agent, static fn (): mixed => JournalServer::tool(CreateMessageTool::class, $arguments)
            ->assertHasNoErrors());
    }

    /**
     * A message of the agent, or of the user outside the page, answering one or none.
     *
     * @param  Option<string>  $answers
     */
    private function written(Actor $writer, string $body, Option $answers = new None()): MessageHeader
    {
        $this->current()->actAs($writer);

        return $this->domain(InboxesApi::class)->send($this->inboxId, $body, $answers);
    }
}
