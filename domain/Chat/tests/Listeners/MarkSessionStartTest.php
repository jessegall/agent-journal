<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\ChatDomain;
use Domain\Chat\Listeners\MarkSessionStart;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Chat\Tests\Support\OpensMarks;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkSessionStart::class)]
final class MarkSessionStartTest extends EngineTestCase
{
    use OpensMarks;
    use SeedsAccounts;
    use SeedsInbox;

    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_an_allowed_session_start_is_marked_once_and_opens_the_exact_reply_it_was_sent(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->chatOf($user, $agent);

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

        $marks = $this->marksIn($inboxId);

        $this->assertCount(1, $marks);
        $this->assertTrue($marks[0]->isOfAction(ChatDomain::class, ToolMarkReader::START));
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
                $agent->actorId(),
                $inboxId,
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('session start'))->assertOk();

        $reply = $this->withToken(self::TOKEN)->postJson('/hooks/claude', $resumed)->assertOk()->json('stdout');

        $keys = array_map(static fn (ChatMark $mark): string => $mark->mark_key->get(), $this->marksIn($inboxId));

        $this->assertSame([ToolMarkReader::START], $keys);
        $this->assertNull($reply);
    }

    #[TestWith(['claude', StreamJsonDriver::class])]
    #[TestWith(['codex', AppServerDriver::class])]
    public function test_a_start_after_a_compaction_draws_the_compaction_line_and_no_start_of_its_own(
        string $provider,
        string $driver,
    ): void {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->chatOf($user, $agent);

        $payload = [
            ...$this->recorded('session start', $provider),
            'source' => 'compact',
        ];

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId(),
                $inboxId,
                DriverRun::hashOf(self::TOKEN),
                driver: $driver,
                workingFolder: None::create(),
            ),
        );

        $this->withToken(self::TOKEN)->postJson("/hooks/{$provider}", $this->recorded('session start', $provider))
            ->assertOk();
        $this->withToken(self::TOKEN)->postJson("/hooks/{$provider}", $payload)->assertOk();

        $keys = array_map(static fn (ChatMark $mark): string => $mark->mark_key->get(), $this->marksIn($inboxId));

        $this->assertSame([ToolMarkReader::START, ToolMarkReader::COMPACT], $keys);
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
