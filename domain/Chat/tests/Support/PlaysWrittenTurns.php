<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\HookEventRunner;
use Closure;
use Domain\Chat\Broadcasts\ChatAgentWordsWritten;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/**
 * Plays a turn in which an agent writes between its tools while its user writes to it, and reads where each of those
 * texts stands in the chat.
 */
trait PlaysWrittenTurns
{
    private const string LAST_WORDS = 'The install is running.';

    /**
     * All that is written in the turn, in the order in which it began.
     */
    private const array TURN = [
        'I look at the build.',
        'No test runs here now, so the install can go.',
        'Which one?',
        'I tell Lydia.',
        'Take the last one.',
        self::LAST_WORDS,
    ];

    /**
     * Has the agent write a text before a tool that reads a file, one before a tool of the journal, one right before a
     * message to another agent, and its closing words, while the user writes in between.
     *
     * @param  RunOrigin  $origin
     * @param  string  $chatId
     * @param  string  $userId  who writes in between
     * @param  Closure(string): void  $say  shows a whole text of the agent
     */
    private function playTurn(RunOrigin $origin, string $chatId, string $userId, Closure $say): void
    {
        $this->freezeSecond();

        $say(self::TURN[0]);
        $this->requestTool($origin, 'Read', ['file_path' => '/app/README.md']);

        $say(self::TURN[1]);
        $this->requestTool($origin, 'mcp__journal__processes_start', ['name' => 'Install']);
        $this->sendAs($userId, $chatId, self::TURN[2]);

        // The second text stands in no message yet, as a reply may follow it.
        $this->assertSame(array_slice(self::TURN, 0, 3), array_keys($this->placesOf($chatId)));

        $say(self::TURN[3]);
        $this->requestTool($origin, 'mcp__journal__messages_create', ['to' => 'agent:7', 'body' => 'It runs.']);
        $this->sendAs($userId, $chatId, self::TURN[4]);

        $say(self::LAST_WORDS);
    }

    /**
     * Writes a message in the chat as the actor.
     */
    private function sendAs(string $actorId, string $chatId, string $words): void
    {
        $this->asActor($actorId, fn () => $this->domain(InboxesApi::class)->send($chatId, $words));
        $this->travel(100)->milliseconds();
    }

    /**
     * Has a worker handle that the agent wants to use the tool.
     *
     * @param  RunOrigin  $origin
     * @param  string  $name
     * @param  array<string, string>  $input
     */
    private function requestTool(RunOrigin $origin, string $name, array $input): void
    {
        $this->travel(100)->milliseconds();

        $callId = (string) Str::ulid();

        $payload = [
            'hook_event_name' => 'PreToolUse',
            'tool_name' => $name,
            'tool_input' => $input,
            'tool_use_id' => $callId,
        ];

        $event = new HookEvent($callId, $origin->runId, $payload, HookResponse::neutral());

        $this->seedHookEvent($origin->actorId, $event);
        $this->app->make(HookEventRunner::class)->run($origin->actorId);

        $this->travel(100)->milliseconds();
    }

    /**
     * What a page that is loaded now shows of the turn from the top down, each text with its place: those of its entries,
     * and among them those the agent is still writing.
     *
     * @param  string  $chatId
     * @return array<string, string>
     */
    private function placesOf(string $chatId): array
    {
        $page = $this->get(route('chats.show', $chatId));
        $places = array_column($page->inertiaProps('entries')['items'], 'position', 'text');

        foreach ($page->inertiaProps('agentText')['replies'] ?? [] as $reply) {
            $words = strip_tags($reply['blocks'][0]['html']);

            $places[trim($words)] = $reply['position'];
        }

        asort($places);

        return array_intersect_key($places, array_flip(self::TURN));
    }

    /**
     * Fails unless the ended turn stands in the chat in the order it was written, each text at the place it had on an open
     * page from its first words on.
     */
    private function assertStandsInOrder(string $chatId): void
    {
        $places = $this->placesOf($chatId);

        $this->assertSame(self::TURN, array_keys($places));

        $written = Event::dispatched(ChatAgentWordsWritten::class)
            ->flatMap(static fn (array $arguments): array => $arguments[0]->words->replies);

        $this->assertCount(4, $written);

        foreach ($written as $reply) {
            $words = strip_tags($reply->blocks[0]->html->get());

            $this->assertStringStartsWith($reply->position, $places[trim($words)]);
        }
    }
}
