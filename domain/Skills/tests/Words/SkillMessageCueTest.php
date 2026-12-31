<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Words;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\ReadSkills\ReadSkillsCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Tests\Support\ShipsWordSkills;
use Domain\Skills\Words\SkillMessageCue;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillMessageCue::class)]
final class SkillMessageCueTest extends EngineTestCase
{
    use ReadsOverview;
    use SeedsAccounts;
    use SeedsInbox;
    use ShipsWordSkills;

    private Actor $agent;

    private string $inboxId;

    private Skill $skill;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class, DeliverMessage::class]);

        $user = $this->actor();

        $this->agent = $this->agentActor();
        $this->inboxId = $this->openInbox('Talk', [$user, $this->agent])->id;
        $this->skill = $this->shipWords('transcripts', 'Reading transcripts', ['transcript', 'transcription']);

        $this->hook(HookType::SessionStarted, ['source' => 'startup']);

        $this->readOverviewAs($this->agent);
    }

    public function test_a_word_in_a_prompt_holds_other_work_until_the_skill_is_read_and_again_after_a_compaction(): void
    {
        $prompt = $this->deliver('Review this transcript');

        $this->assertStringContainsString("Reading transcripts ({$this->skill->id})", $prompt);
        $this->assertStringContainsString('"transcript"', $prompt);

        $this->hook(HookType::PromptSubmitted, ['prompt' => $prompt]);

        $this->assertSame([$this->skill->id], $this->unread());
        $this->assertNotSame(HookDecision::Deny, $this->tool(ToolType::Read)->decision);

        foreach (range(1, 5) as $use) {
            $this->assertNotSame(HookDecision::Deny, $this->tool(ToolType::Write)->decision);
        }

        $held = $this->tool(ToolType::Write);

        $this->assertSame(HookDecision::Deny, $held->decision);
        $this->assertStringContainsString($this->skill->id, $held->reason->get());
        $this->assertStringContainsString('"transcript"', $held->reason->get());
        $this->assertNotSame(HookDecision::Deny, $this->tool(ToolType::Read)->decision);

        $this->asActor($this->agent, fn () => $this->dispatch(new ReadSkillsCommand([$this->skill->id])));

        $this->assertNotSame(HookDecision::Deny, $this->tool(ToolType::Write)->decision);

        $again = $this->deliver('Another transcript.');

        $this->assertStringNotContainsString($this->skill->id, $again);

        $this->hook(HookType::PromptSubmitted, ['prompt' => $again]);

        $this->assertSame([], $this->unread());

        $this->hook(HookType::SessionStarted, ['source' => 'compact']);
        $this->readOverviewAs($this->agent);

        $this->assertSame([], $this->unread());

        $this->hook(HookType::PromptSubmitted, ['prompt' => $this->deliver('The transcripts are in.')]);

        $this->assertSame([$this->skill->id], $this->unread());
    }

    public function test_a_word_inside_another_word_or_in_a_quoted_line_asks_for_nothing(): void
    {
        $prompt = $this->deliver("Old manuscripts.\n> the transcript");

        $this->hook(HookType::PromptSubmitted, ['prompt' => $prompt]);

        $this->assertStringNotContainsString($this->skill->id, $prompt);
        $this->assertSame([], $this->unread());
    }

    public function test_two_skills_of_one_message_wait_together(): void
    {
        $other = $this->shipWords('memos', 'Voice memos', ['voice memo']);

        $this->hook(HookType::PromptSubmitted, ['prompt' => $this->deliver('A voice memo and its transcript')]);

        $this->assertEqualsCanonicalizing([$this->skill->id, $other->id], $this->unread());
    }

    public function test_the_agents_own_words_ask_for_nothing(): void
    {
        $messageId = $this->asActor($this->agent, fn (): string => $this->write('My transcript.'));
        $text = $this->textOf($messageId);

        $this->hook(HookType::PromptSubmitted, ['prompt' => $text]);

        $this->assertStringNotContainsString($this->skill->id, $text);
        $this->assertSame([], $this->unread());
    }

    public function test_a_message_that_comes_during_a_turn_asks_at_the_next_tool(): void
    {
        $this->startTurn();
        $this->write('Here is the transcript.');

        $this->assertSame([], $this->unread());

        $finished = $this->tool(ToolType::Shell, HookType::ToolFinished);

        $this->assertStringContainsString($this->skill->id, $finished->context->getOrElse(''));
        $this->assertSame([$this->skill->id], $this->unread());
    }

    public function test_a_skill_read_before_is_not_asked_for_and_a_restart_keeps_that(): void
    {
        $this->asActor($this->agent, fn () => $this->dispatch(new ReadSkillsCommand([$this->skill->id])));

        $this->hook(HookType::SessionResumed, ['source' => 'resume']);
        $this->readOverviewAs($this->agent);

        $prompt = $this->deliver('The transcript.');

        $this->hook(HookType::PromptSubmitted, ['prompt' => $prompt]);

        $this->assertStringNotContainsString($this->skill->id, $prompt);
        $this->assertSame([], $this->unread());
    }

    public function test_reading_one_of_two_skills_leaves_the_other_to_read(): void
    {
        $other = $this->shipWords('memos', 'Voice memos', ['voice memo']);

        $this->hook(HookType::PromptSubmitted, ['prompt' => $this->deliver('A voice memo and its transcript')]);
        $this->asActor($this->agent, fn () => $this->dispatch(new ReadSkillsCommand([$other->id])));

        $this->assertSame([$this->skill->id], $this->unread());
    }

    public function test_a_deleted_skill_is_no_longer_to_be_read(): void
    {
        $this->hook(HookType::PromptSubmitted, ['prompt' => $this->deliver('The transcript.')]);
        $this->dispatch(new DeleteSkillCommand($this->skill->id));

        $this->assertSame([], $this->unread());
    }

    public function test_another_agent_and_a_prompt_that_holds_no_message_ask_for_nothing(): void
    {
        $other = $this->agentActor();
        $prompt = $this->deliver('The transcript.');

        $this->hook(HookType::PromptSubmitted, ['prompt' => 'Make a transcript of the output.']);

        $this->assertSame([], $this->unread());

        $this->hook(HookType::PromptSubmitted, ['prompt' => $prompt]);

        $frames = ActorFrame::query()->forActor($other->actorId())->forTypes(['skills.read']);

        $this->assertFalse($frames->exists());
    }

    public function test_a_word_past_what_a_tool_shows_of_a_long_message_does_not_count(): void
    {
        $this->startTurn();
        $this->write(str_repeat('word ', 900).'transcript');

        $this->tool(ToolType::Shell, HookType::ToolFinished);

        $this->assertSame([], $this->unread());
    }

    public function test_a_message_that_comes_after_the_last_tool_asks_at_the_stop(): void
    {
        $this->startTurn();

        $this->write('One more transcript.');

        $stop = $this->tool(ToolType::Other, HookType::StopRequested);

        $this->assertStringContainsString($this->skill->id, $stop->reason->getOrElse(''));
        $this->assertSame([$this->skill->id], $this->unread());
    }

    public function test_a_notice_held_with_a_message_asks_once_the_agent_is_given_it(): void
    {
        $messageId = $this->write('A transcript for you.');
        $source = RecordReference::to(Message::class, $messageId)->toText();
        $text = $this->textOf($messageId);
        $data = HoldAgentNoticeData::new($source, $text, $this->inboxId, 1);

        $this->dispatch(new HoldAgentNoticeCommand($this->agent->actorId(), $data));

        $this->assertSame([], $this->unread());

        $this->hook(HookType::PromptSubmitted, ['prompt' => '[journal] News']);

        $this->assertSame([$this->skill->id], $this->unread());
    }

    /**
     * Starts a turn of the agent in the inbox.
     */
    private function startTurn(): void
    {
        $this->dispatch(
            new CreateDriverRunCommand(
                $this->agent->actorId(),
                $this->inboxId,
                DriverRun::hashOf('token'),
                StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );
    }

    /**
     * Writes the message as the signed-in user and gives it as the agent is sent it.
     */
    private function deliver(string $body): string
    {
        return $this->textOf($this->write($body));
    }

    /**
     * The message as the agent reads it.
     */
    private function textOf(string $messageId): string
    {
        $writer = $this->app->make(MessageTextWriter::class);

        return $this->asActor(
            $this->agent,
            fn (): string => $writer->textsOf($this->inboxId, [$messageId], $this->agent)->text,
        );
    }

    /**
     * The id of a new message of who acts.
     */
    private function write(string $body): string
    {
        return $this->app->make(InboxesApi::class)->send($this->inboxId, $body)->id;
    }

    /**
     * The skills the agent has to read now.
     *
     * @return list<string>
     */
    private function unread(): array
    {
        $frames = ActorFrame::query()->forActor($this->agent->actorId())->forTypes(['skills.read'])->get();

        return $frames->flatMap(static fn (ActorFrame $frame): array => $frame->data['unreadIds'])->all();
    }

    /**
     * @param  HookType  $type
     * @param  array<string, string>  $payload
     * @return HookResponse
     */
    private function hook(HookType $type, array $payload): HookResponse
    {
        $call = new HookCall(
            $type->value,
            $payload,
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->listen($call);
    }

    /**
     * The journal's answer on the agent's tool of the type.
     */
    private function tool(ToolType $type, HookType $hook = HookType::ToolRequested): HookResponse
    {
        $call = new HookCall(
            $hook->value,
            [],
            $type,
            toolName: new Some('Tool'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->listen($call);
    }

    /**
     * Sends the agent's hook call to the journal.
     */
    private function listen(HookCall $call): HookResponse
    {
        return $this->asActor(
            $this->agent,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call)),
        );
    }
}
