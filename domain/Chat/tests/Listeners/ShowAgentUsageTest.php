<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\States\Enums\HookType;
use Domain\Chat\Broadcasts\ChatAgentUsageShown;
use Domain\Chat\Listeners\ShowAgentUsage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowAgentUsage::class)]
final class ShowAgentUsageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RecordsNativeChildren;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_the_open_page_takes_what_the_agent_reports_in_use_from_the_broadcast_itself(): void
    {
        $user = $this->actor();
        $agent = $this->hostOn('claude');
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;
        $run = $this->startChatRun($agent, $chatId);

        $this->play($run, 'claude', 'shell command', changes: ['tool_use_id' => 'toolu-first']);

        $events = $this->get(
            route('chats.show', $chatId),
        )->viewData('page')['liveProps']['agentUsage']['listeners'][0]['events'];

        Event::fake([ChatAgentUsageShown::class]);

        $call = ['tool_use_id' => 'toolu-ls', 'tool_input' => ['command' => 'ls']];

        $this->play($run, 'claude', 'shell command', changes: $call);

        Event::assertNotDispatched(ChatAgentUsageShown::class);

        $usage = [
            'journal_context_tokens' => 40_000,
            'journal_context_window' => 200_000,
            'journal_usage_limits' => [['window_minutes' => 300, 'used_percent' => 12, 'resets_at' => 1_800_000_000]],
        ];

        $this->play($run, 'claude', 'tool finished', changes: [...$call, ...$usage]);

        $sent = Event::dispatched(ChatAgentUsageShown::class)->sole()[0];
        $shown = $this->get(route('chats.show', $chatId))->viewData('page')['props']['agentUsage'];

        $this->assertSame([$user->actorId()], $sent->viewerIds);
        $this->assertSame(ChatAgentUsageShown::nameAt(InboxSubject::of($chatId)), $sent->broadcastAs());
        $this->assertContains('.'.$sent->broadcastAs(), $events);
        $this->assertNotNull($shown['context']);
        $this->assertEquals(
            $shown,
            json_decode((string) json_encode($sent->broadcastWith()['__inertia']['props']['agentUsage']), true),
        );
    }

    public function test_the_end_of_a_turn_sends_the_context_of_an_agent_without_limits(): void
    {
        $agent = $this->hostOn('claude');
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $run = $this->startChatRun($agent, $chatId);

        $this->play($run, 'claude', 'shell command');

        Event::fake([ChatAgentUsageShown::class]);

        $usage = ['journal_context_tokens' => 40_000, 'journal_context_window' => 200_000];

        $this->play($run, 'claude', 'stop', changes: $usage);

        $sent = Event::dispatched(ChatAgentUsageShown::class)->sole()[0];

        $this->assertTrue($sent->usage->isDefined());
    }

    public function test_a_changed_context_comes_from_the_call_itself_and_reads_the_agent_and_its_account_once(): void
    {
        $agent = $this->hostOn('claude');
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;

        Event::fake([ChatAgentUsageShown::class]);

        $call = new HookCalled(
            'run',
            $agent->actorId(),
            InboxSubject::of($chatId),
            HookType::ToolFinished->value,
            hookId: '01M9MCQ7XKAE84GJKJ86Z3DTE1',
            decision: HookDecision::Neutral,
            wasStopped: false,
            changesContext: true,
            contextPercent: new Some(42),
        );

        $asked = $this->tablesAskedBy(fn () => $this->app->make(ShowAgentUsage::class)->handle($call));
        $sent = Event::dispatched(ChatAgentUsageShown::class)->sole()[0];

        $this->assertSame(42, $sent->usage->get()->context->get()->percent);
        $this->assertNotContains('driver_runs', $asked);
        $this->assertSame(1, array_count_values($asked)['agents']);
    }

    public function test_an_open_page_follows_the_context_of_an_agent_without_limits_during_its_turn(): void
    {
        $agent = $this->hostOn('claude');
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $run = $this->startChatRun($agent, $chatId);

        $this->play($run, 'claude', 'shell command');

        Event::fake([ChatAgentUsageShown::class]);

        foreach ([40_000, 40_100, 60_000] as $number => $tokens) {
            $this->play($run, 'claude', 'shell command', changes: [
                'tool_use_id' => "toolu-{$number}",
                'journal_context_tokens' => $tokens,
                'journal_context_window' => 200_000,
            ]);
        }

        $sent = Event::dispatched(ChatAgentUsageShown::class)
            ->map(static fn (array $event): int => $event[0]->usage->get()->context->get()->percent);

        $this->assertSame([20, 30], $sent->all());
    }
}
