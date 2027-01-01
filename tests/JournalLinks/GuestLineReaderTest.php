<?php

declare(strict_types=1);

namespace Tests\JournalLinks;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\JournalLinks\Models\GuestLine;
use Domain\JournalLinks\Support\GuestLineReader;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GuestLineReader::class)]
final class GuestLineReaderTest extends EngineTestCase
{
    use SeedsGuestChats;
    use StartsTerminalChats;

    public function test_the_answer_to_a_question_card_stays_with_the_members(): void
    {
        $this->startGuestChat();
        $this->joinGuest();
        $this->workInRun($this->agent, $this->inboxId);
        $data = CreateQuestionData::new(title: 'Which salary?', context: 'For the contract.');
        $question = $this->asActor($this->agent, fn (): mixed => $this->dispatch(new CreateQuestionCommand($data)));

        $this->current()->actAs($this->host);
        $this->dispatch(new AnswerQuestionCommand($question->id, AnswerQuestionData::new(answer: '4,200 a month')));

        $this->assertSame([], $this->lines());
    }

    public function test_the_closing_words_of_a_terminal_answer_what_the_page_asked(): void
    {
        $chat = $this->guestChatInATerminal();
        $this->turnOn($chat, 'Do the tests pass?');

        $this->hook($chat, 'Stop', ['last_assistant_message' => 'They all pass.']);

        $this->assertSame(['Do the tests pass?', 'They all pass.'], $this->lines());
    }

    public function test_an_answer_sent_with_the_message_tool_leaves_too(): void
    {
        $chat = $this->guestChatInATerminal();
        $this->turnOn($chat, 'Do the tests pass?');
        $arguments = ['to' => $chat->inbox_id, 'body' => 'All of them.'];

        $this->asActor($this->agent, static fn (): mixed => JournalServer::tool(CreateMessageTool::class, $arguments)
            ->assertHasNoErrors());

        $this->assertSame(['Do the tests pass?', 'All of them.'], $this->lines());
    }

    /**
     * A terminal chat whose owner let a guest in, who reads it now.
     */
    private function guestChatInATerminal(): TerminalChat
    {
        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $actors = $this->domain(ActorResolver::class);
        $this->host = $actors->actorOf($chat->owner_id);
        $this->agent = $actors->actorOf($chat->agent_actor_id);
        $this->inboxId = $chat->inbox_id;

        $this->inviteGuest();
        $this->take('join', 'first');

        return $chat;
    }

    /**
     * Has the host type the words on the page, and starts the agent's turn that reads them.
     */
    private function turnOn(TerminalChat $chat, string $words): void
    {
        $typed = $this->typed($words);
        $inboxes = $this->domain(InboxesApi::class);
        $versions = [$typed->id => $typed->version];

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => JournalPrompt::of(__('agents.prompts.message_waiting'))]);
        $this->asActor($this->agent, static fn () => $inboxes->read([$chat->inbox_id], $versions));
    }

    /**
     * Sends the hook call through the run of the chat, as the driver's request to the journal does.
     *
     * @param  TerminalChat  $chat
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     */
    private function hook(TerminalChat $chat, string $event, array $payload): void
    {
        $call = new HookCall($event, $payload, ToolType::Other);

        $this->asActor($this->agent, function () use ($chat, $call): void {
            $run = DriverRun::query()->findOrFail($chat->driver_run_id)->asResource();
            $this->app->make(CurrentRun::class)->enter($run);

            $this->dispatch(new ReceiveHookCallCommand($chat->driver_run_id, $call));
        });
    }

    /**
     * What a guest can be given of the chat, in its order.
     *
     * @return list<string>
     */
    private function lines(): array
    {
        return GuestLine::query()->orderBy('number')->pluck('body')->all();
    }
}
