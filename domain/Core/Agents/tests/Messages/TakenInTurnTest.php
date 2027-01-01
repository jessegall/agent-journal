<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\HookEventLock;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Messages\TakenInTurn;
use Domain\Core\Agents\Tests\Support\PlaysRecordedReplies;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsHookEvents;

#[TestSubject(TakenInTurn::class)]
final class TakenInTurnTest extends EngineTestCase
{
    use PlaysRecordedReplies;
    use SeedsAccounts;
    use SeedsHookEvents;
    use SeedsOutsiders;

    public function test_an_answer_that_names_no_message_keeps_what_its_turn_took(): void
    {
        $agent = $this->agentActor();
        $writer = $this->actor();
        $inbox = $this->sharedInbox($this->outsider(), $writer, $agent);
        $typed = new CreateMessageCommand($inbox->id, CreateMessageData::new('When is lunch?'), isFromPage: true);
        $asked = $this->current()->actingAs($writer->actorId(), fn (): string => $this->dispatch($typed)->id);

        $this->promptOf($agent->actorId(), JournalPrompt::of(__('agents.prompts.message_waiting')));
        $this->asActor($agent, fn () => $this->dispatch(new ReadShownMessagesCommand([$inbox->id], [$asked => 1])));
        $this->answerIn($agent, $inbox->id, 'At one.');

        $this->promptOf($agent->actorId(), 'Carry on.');
        $this->answerIn($agent, $inbox->id, 'The build passed.');

        $this->assertSame([$asked], $this->turnIdsOf('At one.'));
        $this->assertSame([], $this->turnIdsOf('The build passed.'));
    }

    public function test_an_answer_of_a_turn_that_goes_on_after_a_cut_off_keeps_no_list(): void
    {
        $agent = $this->agentActor();
        $writer = $this->actor();
        $inbox = $this->sharedInbox($this->outsider(), $writer, $agent);
        $asked = $this->typedBy($writer, $inbox->id, 'When is lunch?');
        $shown = self::presented($inbox->id, $asked, 'When is lunch?');

        $this->promptOf($agent->actorId(), __('agents.prompts.cut_off')."\n\n{$shown}");
        $this->asActor($agent, fn () => $this->dispatch(new ReadShownMessagesCommand([$inbox->id], [$asked => 1])));
        $this->answerIn($agent, $inbox->id, 'At one.');

        $this->assertSame([], $this->turnIdsOf('At one.'));
    }

    public function test_the_hook_of_the_message_tool_is_handled_before_the_list_is_read(): void
    {
        [$agent, $inboxId, $asked] = $this->askedAgent();
        $this->waitingHookOf($agent, $inboxId);

        $this->answerIn($agent, $inboxId, 'At one.');

        $this->assertSame([$asked], $this->turnIdsOf('At one.'));
        $this->assertDatabaseEmpty('hook_events');
    }

    public function test_a_hook_a_worker_holds_that_gave_no_words_leaves_the_list_whole(): void
    {
        [$agent, $inboxId, $asked] = $this->askedAgent();
        $this->waitingHookOf($agent, $inboxId);
        $this->holdAsAWorker($agent->actorId());

        $this->answerIn($agent, $inboxId, 'At one.');

        $this->assertSame([$asked], $this->turnIdsOf('At one.'));
        $this->assertDatabaseCount('hook_events', 1);
    }

    public function test_an_answer_keeps_no_list_while_a_worker_holds_a_hook_that_gave_words(): void
    {
        [$agent, $inboxId] = $this->askedAgent();
        $this->waitingHookOf($agent, $inboxId, textKeys: ['notice']);
        $this->holdAsAWorker($agent->actorId());

        $this->answerIn($agent, $inboxId, 'At one.');

        $this->assertSame([], $this->turnIdsOf('At one.'));
    }

    /**
     * An agent in a shared chat that read the message it was asked in its turn.
     *
     * @return array{Actor, string, string} the agent, the chat and the message
     */
    private function askedAgent(): array
    {
        $agent = $this->agentActor();
        $writer = $this->actor();
        $inbox = $this->sharedInbox($this->outsider(), $writer, $agent);
        $asked = $this->typedBy($writer, $inbox->id, 'When is lunch?');

        $this->promptOf($agent->actorId(), JournalPrompt::of(__('agents.prompts.message_waiting')));
        $this->asActor($agent, fn () => $this->dispatch(new ReadShownMessagesCommand([$inbox->id], [$asked => 1])));

        return [$agent, $inbox->id, $asked];
    }

    /**
     * Leaves the hook of the agent's message tool to be handled.
     *
     * @param  list<string>  $textKeys
     */
    private function waitingHookOf(Actor $agent, string $inboxId, array $textKeys = []): void
    {
        $run = $this->workInRun($agent, $inboxId);
        $payload = ['hook_event_name' => 'PreToolUse', 'tool_name' => 'mcp__journal__messages_create'];
        $event = new HookEvent((string) Str::ulid(), $run->id, $payload, HookResponse::neutral(), $textKeys);

        $this->seedHookEvent($agent->actorId(), $event);
    }

    /**
     * Takes the hooks of the actor on a connection of its own, as a worker that handles them does.
     */
    private function holdAsAWorker(string $actorId): void
    {
        $connection = DB::connectUsing('worker', config()->array('database.connections.pgsql'), force: true);
        $lock = new HookEventLock($connection);

        $this->assertTrue($lock->hasTaken($actorId));
        $this->beforeApplicationDestroyed(static fn () => $lock->release($actorId));
    }

    /**
     * The messages kept with the one of these words.
     *
     * @return list<string>
     */
    private function turnIdsOf(string $body): array
    {
        return json_decode((string) DB::table('messages')->where('body', $body)->value('turn_ids'), true);
    }

    public function test_an_answer_that_names_a_message_keeps_the_others_its_turn_took_too(): void
    {
        $agent = $this->agentActor();
        $writer = $this->actor();
        $inbox = $this->sharedInbox($this->outsider(), $writer, $agent);
        $first = $this->typedBy($writer, $inbox->id, 'What do we pay Ben?');
        $second = $this->typedBy($writer, $inbox->id, 'When is lunch?');

        $this->promptOf($agent->actorId(), JournalPrompt::of(__('agents.prompts.message_waiting')));
        $read = new ReadShownMessagesCommand([$inbox->id], [$first => 1, $second => 1]);
        $this->asActor($agent, fn () => $this->dispatch($read));

        $arguments = ['to' => $inbox->id, 'body' => 'Both at once.', 'repliesToMessage' => $second];
        $this->asActor($agent, static fn (): mixed => JournalServer::tool(CreateMessageTool::class, $arguments)
            ->assertHasNoErrors());

        $this->assertEqualsCanonicalizing([$first, $second], $this->turnIdsOf('Both at once.'));
    }

    /**
     * The id of a message the writer types on the page of the chat.
     */
    private function typedBy(Actor $writer, string $inboxId, string $body): string
    {
        $typed = new CreateMessageCommand($inboxId, CreateMessageData::new($body), isFromPage: true);

        return $this->current()->actingAs($writer->actorId(), fn (): string => $this->dispatch($typed)->id);
    }

    /**
     * Sends the actor's driver the prompt.
     */
    private function promptOf(string $actorId, string $prompt): void
    {
        $call = new HookCall('UserPromptSubmit', ['prompt' => $prompt], ToolType::Other);

        $this->dispatch(new ListenHookCommand($actorId, $call));
    }

    /**
     * Writes the words in the inbox with the message tool.
     */
    private function answerIn(Actor $agent, string $inboxId, string $body): void
    {
        $arguments = ['to' => $inboxId, 'body' => $body];

        $this->asActor($agent, static fn (): mixed => JournalServer::tool(CreateMessageTool::class, $arguments)
            ->assertHasNoErrors());
    }
}
