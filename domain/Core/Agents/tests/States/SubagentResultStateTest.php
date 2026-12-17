<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Data\AssignmentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\SubagentResultState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Override;
use PhpOption\None;

#[StateTest(SubagentResultState::class)]
final class SubagentResultStateTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SUBJECT = 'task:7';

    private const string ANSWER = 'The routes are fine.';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);
    }

    public function test_the_answer_is_quoted_once_in_a_turn_about_the_subject_and_marked_read(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $answerId = $this->asActor($child, fn (): string => $this->write($inboxId, self::ANSWER));

        $this->openRun($parent, self::SUBJECT);

        $this->assertStringContainsString(self::ANSWER, $this->toolRequestOf($parent)->context);
        $this->assertStringNotContainsString(self::ANSWER, $this->toolRequestOf($parent)->context);
        $this->assertDatabaseHas('message_readers', ['message_id' => $answerId, 'actor_id' => $parent->getKey()]);
    }

    public function test_a_turn_about_another_subject_quotes_nothing_and_the_answer_waits(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, self::ANSWER));
        $this->openRun($parent, 'task:8');

        $this->assertStringNotContainsString(self::ANSWER, $this->toolRequestOf($parent)->context);
    }

    public function test_an_answer_the_parent_read_itself_is_not_quoted(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $answerId = $this->asActor($child, fn (): string => $this->write($inboxId, self::ANSWER));

        $this->asActor($parent, fn () => $this->domain(InboxesApi::class)->read($inboxId, [$answerId]));
        $this->openRun($parent, self::SUBJECT);

        $this->assertStringNotContainsString(self::ANSWER, $this->toolRequestOf($parent)->context);
    }

    /**
     * A parent and its journal subagent, with the parent's brief as the first message of their inbox.
     *
     * @return array{Actor, Actor, string}
     */
    private function assignedFamily(): array
    {
        $accountId = $this->codexAccount('Agents');
        $actors = $this->domain(ActorsApi::class);
        $parent = $actors->findOrFail($this->agentOn($accountId)->actorId);
        $child = $actors->findOrFail($this->agentOn($accountId)->actorId);
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Routes']), [$parent, $child]);
        $briefId = $this->asActor($parent, fn (): string => $this->write($inbox->id, 'Read the routes.'));
        $origin = new RunOrigin('run', $parent->getKey(), self::SUBJECT);
        $data = AssignmentData::forRequest($origin, 'Reviewer', 'Routes', 'Read the routes.', 'read', None::create());

        $this->dispatch(new AssignSubagentCommand($parent->getKey(), $child->getKey(), $inbox->id, $briefId, $data));

        return [$parent, $child, $inbox->id];
    }

    /**
     * Writes the text in the inbox as the actor signed in, and gives the message's id.
     */
    private function write(string $inboxId, string $body): string
    {
        $data = CreateMessageData::from(['body' => $body]);

        return $this->domain(InboxesApi::class)->createMessage($inboxId, $data)->id;
    }

    /**
     * Opens a run of the actor's program about the subject.
     */
    private function openRun(Actor $actor, string $subject): void
    {
        $token = DriverRun::hashOf('token-'.$subject);
        $type = DriverRunType::Terminal;

        $this->dispatch(new CreateDriverRunCommand($actor->getKey(), $subject, $token, AppServerDriver::class, None::create(), $type));
    }

    /**
     * The answer to the actor's program asking to use the shell.
     */
    private function toolRequestOf(Actor $actor): HookResponse
    {
        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());

        return $this->asActor($actor, fn (): HookResponse => $this->dispatch(new ListenHookCommand($actor->getKey(), $call)));
    }
}
