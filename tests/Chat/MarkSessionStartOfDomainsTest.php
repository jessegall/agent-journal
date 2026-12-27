<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\Listeners\MarkSessionStart;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\OpensMarks;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(MarkSessionStart::class)]
final class MarkSessionStartOfDomainsTest extends EngineTestCase
{
    use OpensMarks;
    use SeedsAccounts;
    use SeedsInbox;

    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_a_fellow_member_reads_what_the_agent_was_told_at_its_start(): void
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
                $agent->actorId(),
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

        $this->assertStringContainsString(ReadOverviewTool::NAME, $reply);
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
                $agent->actorId(),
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

        return $this->openInbox('Talk', $members)->id;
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
