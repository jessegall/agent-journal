<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Cards;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\Model;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Http\Enums\IconStatus;
use App\Http\Screens\Attributes\ChildPlace;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\SwitchAgentAbilities\SwitchAgentAbilitiesCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\SwitchAgentAbilitiesData;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\WorkStandings;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsPanelLists;

#[TestSubject(StartedAgentsCard::class)]
final class StartedAgentsCardTest extends EngineTestCase
{
    use OpensCards;
    use ReadsPanelLists;
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_a_chat_without_children_has_no_button_and_an_empty_list(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);

        $this->assertTrue($this->badgeIn($chat->id, StartedAgentsCard::class)['isHidden']);

        $card = $this->cardIn($chat->id, StartedAgentsCard::class);

        $this->assertSame([], $card['items']['items']);
        $this->assertSame(['items'], array_keys($this->cardIn($chat->id, StartedAgentsCard::class, 'items')));
        $this->assertSame(__('chat.pages.started_agents.empty_notice.title'), $card['panel']['emptyNotice']['title']);
    }

    public function test_the_card_offers_the_switch_only_while_its_agent_starts_none(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $chat = $this->openInbox('Talk', [$this->actor(), $agent]);
        $found = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($agent->actorId()))->get();

        $this->assertNull($this->cardIn($chat->id, StartedAgentsCard::class)['startSwitch']);

        $data = SwitchAgentAbilitiesData::new(startsAgents: false);

        $this->dispatch(new SwitchAgentAbilitiesCommand($found->id, $data));

        $switch = $this->cardIn($chat->id, StartedAgentsCard::class)['startSwitch'];

        $this->assertSame(__('agents.switches.starts'), $switch['title']);
    }

    public function test_the_address_of_the_card_opens_the_chat_with_the_card_open(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $key = ChildPlace::of(StartedAgentsCard::class)->key;

        $address = route('chats.show', [
            'inbox' => $chat->id,
            'card' => $key,
        ]);

        $this->get(route('chats.subagents', $chat->id))->assertRedirect($address);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('panel.openKey')
            ->where('cards.0.key', $key)
            ->where('cards.0.href', route('chats.subagents', $chat->id))
            ->where('cards.0.opensWithPage', true)
            ->where('cards.1.opensWithPage', false));
    }

    public function test_the_button_counts_the_children_at_work_and_stays_once_they_are_done(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start', 'done');
        $this->play($runId, 'claude', 'subagent start', 'busy');

        $this->assertSame(2, $this->badgeIn($chatId, StartedAgentsCard::class)['count']);

        $this->play($runId, 'claude', 'subagent stop', 'done');
        $this->play($runId, 'claude', 'subagent stop', 'busy');

        $badge = $this->badgeIn($chatId, StartedAgentsCard::class);

        $this->assertSame(0, $badge['count']);
        $this->assertFalse($badge['isHidden']);
    }

    public function test_the_native_children_stand_in_the_group_of_their_status_with_the_sort_of_tool_they_use_now(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start', 'done');
        $this->play($runId, 'claude', 'subagent stop', 'done');
        $this->play($runId, 'claude', 'subagent launch');
        $this->play($runId, 'claude', 'subagent start', 'busy');
        $this->play($runId, 'claude', 'subagent tool call', 'busy');

        [$busy, $done] = $this->cardIn($chatId, StartedAgentsCard::class)['items']['items'];

        $this->assertNotSame(self::RECORDED_TITLE, $busy['label']);
        $this->assertSame(self::RECORDED_TITLE, $busy['aside']);
        $this->assertSame(__('chat.pages.started_agents.now.read'), $busy['line']);
        $this->assertSame(IconStatus::Working->value, $busy['iconStatus']);
        $this->assertFalse($busy['mark']['isDashed']);
        $this->assertSame(WorkStatus::Running->value, $busy['group']['key']);
        // The line of a done child is how its result begins.
        $this->assertSame('two', $done['line']);
        $this->assertSame(IconStatus::Done->value, $done['iconStatus']);
        $this->assertSame(WorkStatus::Finished->value, $done['group']['key']);
        $this->assertTrue($done['group']['isFolded']);
        $this->assertSame([false, true], [$busy['hasEnded'], $done['hasEnded']]);
        $this->assertSame([true, false], [isset($busy['note']), isset($done['note'])]);
        $this->assertSame([false, true], [isset($busy['noteTime']), isset($done['noteTime'])]);
    }

    public function test_a_child_shows_the_mark_of_its_driver_and_the_model_it_was_asked_to_run_on(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent launch', changes: ['tool_input' => ['model' => Model::Luna->value]]);
        $this->play($runId, 'claude', 'subagent start');

        [$child] = $this->cardIn($chatId, StartedAgentsCard::class)['items']['items'];
        $driver = $this->app->make(DriverRegistry::class)->markOf(AppServerDriver::class)->label;

        $this->assertSame($driver, $child['mark']['driver']['label']);
        $this->assertSame(__('chat.agent_bar.thinking_label'), $child['line']);
        $this->assertStringContainsString(Model::Luna->label(), $child['noteLine']);
        $this->assertStringContainsString(__('agents.facts.native'), $child['noteLine']);
    }

    public function test_a_child_that_waits_for_a_process_needs_nobody(): void
    {
        Queue::fake();

        $actor = $this->actor();
        $host = $this->host();
        $child = $this->agentOn($host->accountId);
        $chat = $this->openInbox('Talk', [$actor, $host]);
        $work = $this->openInbox('Routes', [$host, $child]);
        $subject = InboxSubject::of($chat->id);
        $data = AssignmentReceiptData::new($subject, hash('sha256', 'request'), hash('sha256', 'Read the routes.'));
        $command = new AssignAgentCommand($host->id, $child->id, $work->id, 'Read the routes.', $data);
        $event = new AgentWaitStarted($child->actorId(), 'process', 'Tests', new Some($work->id));

        $this->asActor($host, fn () => $this->dispatch($command));

        $starting = $this->cardIn($chat->id, StartedAgentsCard::class)['items']['items'][0];

        $this->assertSame(IconStatus::Open->value, $starting['iconStatus']);

        $this->dispatch(new ListenEventCommand($child->actorId(), $event));

        $waiting = $this->cardIn($chat->id, StartedAgentsCard::class)['items']['items'][0];

        $this->assertSame(IconStatus::Resting->value, $waiting['iconStatus']);
        $this->assertSame(__('agents.work_status.wait.process'), $waiting['line']);
        $this->assertFalse($this->badgeIn($chat->id, StartedAgentsCard::class)['needsViewer']);
    }

    public function test_a_done_child_shows_how_its_result_begins(): void
    {
        Queue::fake();

        $actor = $this->actor();
        $host = $this->host();
        $child = $this->agentOn($host->accountId);
        $chat = $this->openInbox('Talk', [$actor, $host]);
        $work = $this->openInbox('Routes', [$host, $child]);
        $subject = InboxSubject::of($chat->id);
        $data = AssignmentReceiptData::new($subject, hash('sha256', 'request'), hash('sha256', 'Read the routes.'));
        $command = new AssignAgentCommand($host->id, $child->id, $work->id, 'Read the routes.', $data);

        $this->asActor($host, fn () => $this->dispatch($command));
        $this->asActor($child, fn () => $this->domain(InboxesApi::class)->send(
            $work->id,
            "**Two routes** are unguarded.\n\nBoth are listed below.",
        ));

        [$done] = $this->cardIn($chat->id, StartedAgentsCard::class)['items']['items'];

        $this->assertSame('Two routes are unguarded.', $done['line']);
    }

    public function test_a_child_whose_session_ended_first_is_interrupted(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start');

        $this->dispatch(new EndDriverRunCommand($runId));

        [$child] = $this->cardIn($chatId, StartedAgentsCard::class)['items']['items'];

        $this->assertTrue($child['mark']['isDashed']);
        $this->assertSame(IconStatus::Failed->value, $child['iconStatus']);
        $this->assertSame(WorkStatus::Interrupted->value, $child['group']['key']);
        $this->assertFalse($child['group']['isFolded']);
        $this->assertTrue($child['hasEnded']);
    }

    public function test_more_finished_children_take_no_more_queries_to_place(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->finishChildren($runId, 'first', 2);

        $queryCount = $this->countStandingQueries($chatId);

        $this->finishChildren($runId, 'second', 3);

        $this->assertSame($queryCount, $this->countStandingQueries($chatId));
    }

    public function test_a_read_of_the_card_brings_only_the_child_that_changed_to_merge_with_the_held_ones(): void
    {
        $this->freezeSecond();

        [$chatId, $runId] = $this->hostInChat();

        $this->finishChildren($runId, 'done', 2);

        $this->play($runId, 'claude', 'subagent start', 'busy');

        $held = $this->cardIn($chatId, StartedAgentsCard::class)['items'];

        $this->play($runId, 'claude', 'subagent stop', 'busy');

        $address = route('chats.show', $chatId);
        $list = $this->readListAgain($address, StartedAgentsCard::valueName('items'), $held['items']);

        $this->assertSame([$held['keys'][0]], array_column($list['items'], 'key'));
        $this->assertSame(WorkStatus::Finished->value, $list['items'][0]['group']['key']);
        $this->assertSame($held['keys'], $list['keys']);
    }

    /**
     * Starts and ends this many native children of the run.
     */
    private function finishChildren(string $runId, string $name, int $count): void
    {
        foreach (range(1, $count) as $number) {
            $this->play($runId, 'claude', 'subagent start', "{$name}-{$number}");
            $this->play($runId, 'claude', 'subagent stop', "{$name}-{$number}");
        }
    }

    /**
     * How many queries it takes to know how every child agent of the chat stands.
     */
    private function countStandingQueries(string $chatId): int
    {
        $agents = $this->domain(AgentsApi::class);
        $filters = AgentFilters::startedUnder(InboxSubject::of($chatId))->undismissed();
        $standings = $this->app->make(WorkStandings::class);

        DB::flushQueryLog();

        DB::enableQueryLog();

        $agents->findMany($filters, $standings);

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /**
     * A chat of the signed-in user and a host agent, with a run of the host's driver about the chat.
     *
     * @return array{string, string}
     */
    private function hostInChat(): array
    {
        $actor = $this->actor();
        $host = $this->host();
        $chat = $this->openInbox('Talk', [$actor, $host]);

        return [$chat->id, $this->startChatRun($host, $chat->id)];
    }
}
