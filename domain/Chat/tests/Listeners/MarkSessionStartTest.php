<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Listeners\MarkSessionStart;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkRegistry;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;

#[ListenerTest(MarkSessionStart::class)]
final class MarkSessionStartTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The token.
     */
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_an_allowed_session_start_is_marked_once_and_opens_the_exact_reply_it_was_sent(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->chatOf($user, $agent);

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->getKey(),
                $inboxId,
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $reply = $this->withToken(self::TOKEN)
            ->postJson('/hooks/claude', $this->recorded('session start'))
            ->assertOk()
            ->json('stdout');

        $marks = $this->marksIn($inboxId);

        $this->assertCount(1, $marks);
        $this->assertTrue($marks[0]->isOfAction(ChatDomain::class, MarkRegistry::START));
        $this->assertTrue(Option::fromValue($reply)->isSameAs($this->dialogOf($marks[0])->content->get()->hook));
    }

    public function test_a_resumed_session_marks_no_start_and_is_given_no_start_context_again(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->chatOf($user, $agent);

        $resumed = [
            ...$this->recorded('session start'),
            'source' => 'resume',
        ];

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->getKey(),
                $inboxId,
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('session start'))->assertOk();

        $reply = $this->withToken(self::TOKEN)->postJson('/hooks/claude', $resumed)->assertOk()->json('stdout');

        $keys = array_map(static fn (ChatMark $mark): string => $mark->mark_key->get(), $this->marksIn($inboxId));

        $this->assertSame([MarkRegistry::START], $keys);
        $this->assertNull($reply);
    }

    public function test_a_start_after_a_compaction_draws_the_compaction_line_and_then_the_start(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->chatOf($user, $agent);

        $payload = [
            ...$this->recorded('session start'),
            'source' => 'compact',
        ];

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->getKey(),
                $inboxId,
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('session start'))->assertOk();
        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $payload)->assertOk();

        $keys = array_map(static fn (ChatMark $mark): string => $mark->mark_key->get(), $this->marksIn($inboxId));

        $this->assertSame([MarkRegistry::START, MarkRegistry::COMPACT, MarkRegistry::START], $keys);
        $this->assertTrue($this->dialogOf($this->marksIn($inboxId)[0])->content->isDefined());
    }

    public function test_a_fellow_member_reads_a_start_that_holds_the_agent_s_memories(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->chatOf($user, $agent);

        $this->asActor(
            $agent,
            fn () => $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: 'Canary', weight: 9))),
        );

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->getKey(),
                $inboxId,
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $reply = $this->withToken(self::TOKEN)
            ->postJson('/hooks/claude', $this->recorded('session start'))
            ->assertOk()
            ->json('stdout');

        $dialog = $this->dialogOf($this->marksIn($inboxId)[0]);

        $this->assertStringContainsString('Canary', $reply);
        $this->assertSame($reply, $dialog->content->get()->hook->get());
    }

    public function test_a_refused_session_start_marks_nothing(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->chatOf($user, $agent);
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.SessionStarted AS hook\n  DENY \"Not now.\"\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'No start', source: $source)),
        );

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->getKey(),
                $inboxId,
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('session start'))->assertOk();

        $this->assertSame([], $this->marksIn($inboxId));
    }

    /**
     * A chat of the user and the agent; gives its id.
     */
    private function chatOf(Actor $user, Actor $agent): string
    {
        $members = [$user, $agent];

        return $this->domain(Inboxes::class)->create(label: 'Talk', members: $members)->id;
    }

    /**
     * The marks of the chat, the first first.
     *
     * @param  string  $chatId
     * @return list<ChatMark>
     */
    private function marksIn(string $chatId): array
    {
        return ChatMark::query()->inInbox($chatId)->firstUpTo(20)->get()->values()->all();
    }

    /**
     * What the mark opens.
     */
    private function dialogOf(ChatMark $mark): MarkDialogData
    {
        return $this->app->make(MarkRegistry::class)->read($mark);
    }

    /**
     * @param  string  $hookType
     * @param  string  $provider
     * @return array<string, mixed>
     */
    private function recorded(string $hookType, string $provider = 'claude'): array
    {
        $path = base_path("tests/Recordings/Hooks/{$provider}-hooks.json");
        $recording = json_decode((string) file_get_contents($path), true);

        return $recording['payloads'][$hookType];
    }
}
