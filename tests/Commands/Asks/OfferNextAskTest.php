<?php

declare(strict_types=1);

namespace Tests\Commands\Asks;

use App\Actors\AttentionOrigin;
use App\Actors\AttentionOutcome;
use App\Actors\Contracts\ActorAttention;
use App\Asks\AskAttention;
use App\Asks\Commands\AskSupervisor\AskSupervisorCommand;
use App\Asks\Commands\OfferNextAsk\OfferNextAskCommand;
use App\Asks\Commands\ReplyToAsk\ReplyToAskCommand;
use App\Bus\Contracts\CommandBus;
use App\Engine\Enums\NoSubject;
use App\Models\Agents\AgentStackRow;
use App\Models\Asks\AskLevel;
use App\Processes\Readers\Contracts\Work\WorkProgress;
use App\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use App\Profiles\ProfileProposal;
use App\Sessions\States\ReadyState;
use App\Stacks\Contracts\FrameFactory;
use App\Stacks\StartPayloads\AskLevelStart;
use App\Stacks\States;
use App\Stacks\StateTypes;
use App\Support\ActorReference;
use App\Support\Storage\FrameRecord;
use App\Support\Storage\FrameRecords;
use App\Support\Ticks\TickingTypes;
use App\Values\StackTarget;
use App\Values\WorkReference;
use Carbon\CarbonImmutable;
use Domain\Tasks\TasksDomain;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\CommitsHookRows;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestIds;
use Tests\TestCase;

#[TestsCommand(OfferNextAskCommand::class)]
final class OfferNextAskTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [
        'ask_levels', 'asks', 'ask_requesters', 'supervisor_changes', 'supervisor_links',
        'assignments', 'command_receipts', 'session_tokens', 'agent_sessions', 'agents', 'profile_revisions', 'profiles',
        'agent_stacks', 'tasks',
    ];

    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    public function test_only_the_first_ask_enters_the_stack_its_close_offers_the_next_and_reply_attention_recovers_once(): void
    {
        $this->activateProfiles();
        $requester = TestStart::start('journal-worker');
        $recipient = TestStart::start('journal-code-reviewer');
        $holder = ActorReference::of($recipient->agent);
        $author = ActorReference::of($requester->agent);
        $attention = $this->mock(ActorAttention::class);
        $attention->shouldReceive('request')->withArgs(
            fn (ActorReference $actor, AttentionOrigin $origin) => $actor->isSameAs($holder),
        )->twice()->andReturn(AttentionOutcome::accepted('holder-turn-request', 1));
        $attention->shouldReceive('request')->withArgs(
            fn (ActorReference $actor, AttentionOrigin $origin) => $actor->isSameAs($author),
        )->twice()->andReturn(AttentionOutcome::noRuntime(), AttentionOutcome::accepted('reply-turn-request', 1));
        $now = CarbonImmutable::now();
        new AgentStackRow()->startFor(
            new StackTarget($recipient->agent->id, $recipient->session->id),
            new FrameRecords([
                new FrameRecord(
                    'ready',
                    StateTypes::keyOf(ReadyState::class),
                    NoSubject::None,
                    true,
                    1,
                    $now,
                    ['agentId' => 'agent', 'sessionId' => 'session'],
                ),
            ]),
            new TickingTypes([]),
        );
        $requester->startRequest($this->app);
        $this->app->instance(ActorAttention::class, $attention);
        $commands = $this->app->make(CommandBus::class);
        $first = $commands->run(new AskSupervisorCommand('First question', 'first'));
        $second = $commands->run(new AskSupervisorCommand('Next question', 'second'));
        $firstLevel = AskLevel::query()->where('ask_id', $first->id)->sole();
        $secondLevel = AskLevel::query()->where('ask_id', $second->id)->sole();
        $progress = $this->app->make(WorkProgress::class);
        $firstWork = $this->workOf(new AskLevelStart($firstLevel));
        $secondWork = $this->workOf(new AskLevelStart($secondLevel));
        $this->assertNotNull($progress->enteredAt($holder, $firstWork));
        $this->assertNull($progress->enteredAt($holder, $secondWork));

        $recipient->startRequest($this->app);
        $this->app->instance(ActorAttention::class, $attention);
        $this->app->make(CommandBus::class)->run(new ReplyToAskCommand($first, 'Check the input.'));
        $this->assertNotNull($progress->enteredAt($holder, $secondWork));
        $this->assertSame(AskLevel::PENDING_DELIVERY, $firstLevel->refresh()->attention);

        $delivery = $this->app->make(AskAttention::class);
        $delivery->recover();
        $delivery->recover();
        $this->assertSame('reply-turn-request', $firstLevel->refresh()->attention);
    }

    private function activateProfiles(): void
    {
        $this->journal->actAsUserId(TestIds::of(1));
        $this->app->make(CommandBus::class)->run(new ActivateProfilesCommand(ProfileProposal::fromConfiguration(
            (array) config('journal.profiles'),
        )));
    }

    /**
     * The work the answering state of the level does, as its pushed frame names it.
     */
    private function workOf(AskLevelStart $start): WorkReference
    {
        $state = $this->app->make(States::class)->make($start);

        return $this->app->make(FrameFactory::class)->frameOf($state)->record()->workReference();
    }
}
