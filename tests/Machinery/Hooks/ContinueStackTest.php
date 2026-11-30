<?php

declare(strict_types=1);

namespace Tests\Machinery\Hooks;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Enums\ConversationModeType;
use App\Models\Agents\AgentSession;
use App\Models\Agents\AgentStackRow;
use App\Models\Drivers\DriverConversation;
use App\Models\Sessions\SessionPolicy;
use App\Sessions\AgentSessions;
use App\Sessions\Contracts\StartTransaction;
use App\Sessions\Enums\StartOriginType;
use App\Sessions\States\Support\SessionStateLifecycle;
use App\Sessions\Values\FrozenWorkspace;
use App\Sessions\Values\StartPolicy;
use App\States\Exceptions\StateTransferUnknown;
use App\States\References\SubjectReference;
use App\States\StateTypes;
use App\Support\Storage\FrameRecord;
use App\Support\Storage\FrameRecords;
use App\Values\StackTarget;
use App\Values\StartRequest;
use Carbon\CarbonImmutable;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Tests\Fixtures\Agents\TestSelections;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Support\WithActiveAccount;
use Tests\TestCase;

/**
 * A session that resumes an agent's conversation opens its stack with the durable frames of the agent's last
 * closed stack: owed work carries over, a new conversation starts bottom-only, and a frame nothing registers
 * refuses the start.
 */
#[TimeLimit(seconds: 4, reason: 'It starts test agent sessions and empties the hook tables.')]
#[TestsMachinery(AgentSessions::class)]
final class ContinueStackTest extends TestCase
{
    use RefreshHookDatabase;
    use WithActiveAccount;

    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    public function test_a_resumed_session_carries_owed_work(): void
    {
        $old = $this->closedStackWith(['tasks.work']);

        $continued = $this->nextSession($old, ConversationModeType::Resume);

        $this->assertSame(['core.ready', 'core.profile', 'core.closing_words', 'tasks.work'], $this->typeKeysOf($continued));
    }

    public function test_the_start_command_carries_the_chosen_conversations_durable_frames(): void
    {
        $this->journal->owner()->showDriverArrangements();
        $this->chooseActiveAccounts();
        $old = $this->closedStackWith(['tasks.work']);
        $policy = StartPolicy::withoutProfile(TestSelections::onHost());
        $conversation = $old->session->currentConversation()->firstOrFail();
        $old->session->endAt(CarbonImmutable::now());

        $answer = $this->journal->asOwner(new StartAgentCommand(new StartRequest(
            TestSelections::requestId(),
            $old->agent->id,
            TestSelections::of(),
            StartOriginType::OwnerRequest,
            null,
            null,
            ConversationModeType::Resume,
            null,
            $policy,
            DriverType::Headless,
            conversationTarget: $conversation->native_id,
            conversationId: $conversation->id,
        )));

        $resumed = AgentSession::query()->findOrFail($answer->sessionId);
        $this->assertContains('tasks.work', $this->typeKeysOf($resumed));
    }

    public function test_a_new_conversation_starts_with_the_bottom_alone(): void
    {
        $old = $this->closedStackWith(['tasks.work']);

        $fresh = $this->nextSession($old, ConversationModeType::New);

        $this->assertSame(['core.ready', 'core.profile', 'core.closing_words'], $this->typeKeysOf($fresh));
    }

    public function test_a_frame_nothing_registers_refuses_the_start(): void
    {
        $old = $this->closedStackWith(['gone.state']);

        $this->expectException(StateTransferUnknown::class);

        $this->nextSession($old, ConversationModeType::Resume);
    }

    /**
     * @param  list<string>  $typeKeys
     */
    private function closedStackWith(array $typeKeys): TestStart
    {
        $start = $this->journal->signedStart('Writer', 'writing-helper');
        $start->openStack($this->app);
        SessionPolicy::create($start->session, FrozenWorkspace::ofAgent($start->agent), StartPolicy::mainOnHost());
        $start->session->enterConversation(DriverConversation::create($start->session, 'settings', 'native-thread', null));
        $row = AgentStackRow::query()->withoutGlobalScopes()->where('session_id', $start->session->id)->sole();
        $frames = [$row->frames->all()[0]];

        foreach ($typeKeys as $position => $typeKey) {
            $subject = new SubjectReference(Task::factory()->create(['title' => 'Owed work'])->id, 1);
            $frames[] = new FrameRecord(
                "frame-{$position}",
                $typeKey,
                $subject,
                false,
                1,
                CarbonImmutable::now(),
            );
        }

        $row->saveFrames(new FrameRecords($frames), $this->app->make(StateTypes::class)->ticking());
        $row->closeAt(CarbonImmutable::now());

        return $start;
    }

    private function nextSession(TestStart $old, ConversationModeType $mode): AgentSession
    {
        $session = $this->app->make(AgentSessions::class)
            ->start($old->agent, TestSelections::of(), TestSelections::requestId());
        $conversationId = $mode === ConversationModeType::Resume ? $old->session->current_conversation_id : null;
        $target = new StackTarget($old->agent->id, $session->id);
        $this->app->make(StartTransaction::class)->runForSession(
            $session->id,
            fn () => $this->app->make(SessionStateLifecycle::class)->open($target, $conversationId),
        );

        return $session;
    }

    /**
     * @return list<string>
     */
    private function typeKeysOf(AgentSession $session): array
    {
        $row = AgentStackRow::query()->withoutGlobalScopes()->where('session_id', $session->id)->sole();

        return array_map(fn (FrameRecord $record) => $record->typeKey, $row->frames->all());
    }
}
