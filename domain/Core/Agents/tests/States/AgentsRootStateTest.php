<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;
use PhpOption\Some;

#[StateTest(AgentsRootState::class)]
final class AgentsRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The run the agent finished its turn in.
     */
    private const string RUN = '01J0000000000000000000RUN0';

    public function test_an_agent_starts_with_its_shell_line_messages_and_published_text_states(): void
    {
        $actorId = $this->agentActor()->getKey();

        foreach ([
            'agents.shell_line',
            'agents.messages',
            'agents.published_text',
        ] as $type) {
            $this->assertDatabaseHas('actor_frames', ['actor_id' => $actorId, 'type' => $type]);
        }
    }

    public function test_a_stack_saved_before_the_split_answers_its_next_hooks_as_before(): void
    {
        $actorId = $this->agentActor()->getKey();
        $notice = 'Message 7 waits for you.';

        ActorFrame::query()->ofActor($actorId)->ofTypes(['agents.published_text'])->delete();

        ActorFrame::query()->ofActor($actorId)->ofTypes(['agents.root'])->update(['data' => json_encode([
            'heldNotices' => [
                'message:7' => $notice,
            ],
            'heldInboxIds' => [],
            'isHeldWorkAnnounced' => false,
            'isStopRequested' => false,
            'sentTextDigest' => '',
        ])]);

        ActorFrame::query()->ofActor($actorId)->ofTypes(['agents.shell_line'])->update(['data' => json_encode([
            'unclassified' => [
                'zork' => 'zork --fast',
            ],
            'toolUses' => 2,
            'unannounced' => [],
        ])]);

        $migration = require base_path('domain/Core/Agents/database/migrations/2026_12_24_100000_split_agent_frames.php');

        $migration->up();

        $converted = ActorFrame::query()->ofActor($actorId)->ofTypes([
            'agents.published_text',
            'agents.classify_commands',
        ])->count();

        $this->assertSame(2, $converted);
        $this->assertSame(__('agents.states.held_notices.wake'), $this->wakeOf($actorId)->context);
        $this->assertStringContainsString($notice, $this->toolRequestOf($actorId)->context);
    }

    public function test_an_answer_with_the_reply_command_to_a_message_already_replied_to_is_told_at_the_next_tool(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor(), $agent]);
        $question = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Ready?']));
        $answer = CreateMessageData::from(['body' => 'Yes']);

        $this->asActor($agent, fn () => $inboxes->createReply($inbox->id, new Some($question->id), $answer));

        $origin = new RunOrigin(self::RUN, $agent->getKey(), "inbox:{$inbox->id}");
        $command = strtoupper($inbox->id);
        $words = CreateMessageData::from(['body' => "![reply:inbox={$command},message={$question->number}] Yes"]);

        $this->asActor($agent, fn () => $inboxes->createTurnReply($inbox->id, $origin, None::create(), $words));

        $told = __('agents.states.root.reply_dropped', ['number' => $question->number]);

        $this->assertStringContainsString($told, $this->toolRequestOf($agent->getKey())->context);
    }

    /**
     * The answer to the waiter beside the actor's program asking whether work waits.
     */
    private function wakeOf(string $actorId): HookResponse
    {
        return $this->dispatch(new ListenHookCommand($actorId, HookCall::ofHookType(HookType::WakeRequested)));
    }

    /**
     * The answer to the actor's program asking to use the shell.
     */
    private function toolRequestOf(string $actorId): HookResponse
    {
        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
