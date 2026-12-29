<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Contracts\ChatAgents;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Http\Pages\ChatPlansPage;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PlanResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatPlansPage::class)]
final class ChatPlansPageTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsInbox;

    public function test_the_tab_lists_the_docked_plans_each_opening_in_the_panel(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $panelAddress = route('chats.plans.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ], absolute: false);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->get(route('chats.plans', ['inbox' => $chatId]));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(35, count($queries));
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatPlansPage::class)->key)
            ->has('items.items', 1)
            ->where('items.items.0.href', $panelAddress)
            ->where('items.items.0.group.key', PlanStatus::Draft->value)
            ->has('items.items.0.line')
            ->where('dock.items.0.card.href', $panelAddress)
            ->where('dock.items.0.card.contextMenu', null));
    }

    public function test_a_completed_plan_stays_in_the_tab_after_its_card_left_the_dock(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $this->dispatch(new UpdatePlanCommand($recordId, UpdatePlanData::new(status: PlanStatus::Completed)));

        $this->get(route('chats.plans', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.items.0.key', $recordId)
            ->where('items.items.0.group.isFolded', true)
            ->where('items.items.0.hasEnded', true));
    }

    public function test_the_tab_is_empty_for_a_chat_without_docked_plans(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;

        $this->get(route('chats.plans', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 0));
    }

    public function test_an_agent_plan_stands_only_in_the_oldest_chat_it_shares_with_a_user(): void
    {
        $user = $this->actor();
        [$first, $child] = $this->assignedFamily();
        $second = $this->agentOn($this->codexAccount('Second'));
        $home = $this->openInbox('Home', [$user, $first])->id;
        $this->travel(1)->minute();
        $elsewhere = $this->openInbox('Elsewhere', [$user, $first, $second, $child])->id;
        $command = new CreatePlanCommand(CreatePlanData::new(title: 'Roadmap'));
        $plan = $this->asActor($first, fn (): PlanResource => $this->dispatch($command));
        $childPlan = $this->asActor($child, fn (): PlanResource => $this->dispatch($command));
        $reference = RecordReference::to(Plan::class, $plan->id);

        $this->domain(InboxesApi::class)->send($elsewhere, "Look at plan {$plan->number}.");
        $this->domain(ChatApi::class)->dockRecord($elsewhere, $reference);

        $this->assertTrue($this->app->make(LinkReader::class)->isLinked(
            RecordReference::to(Inbox::class, $elsewhere),
            $reference,
        ));

        $agents = $this->app->make(ChatAgents::class);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $homeActors = $agents->homeMainActorIds($home);
        $homeQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame([$first->actorId()], $homeActors);
        $this->assertLessThanOrEqual(3, count($homeQueries));

        $homePage = $this->get(route('chats.plans', ['inbox' => $home]));
        $homePage->assertInertia(fn (AssertableInertia $page) => $page->has('items.items', 2));
        $this->assertEqualsCanonicalizing(
            [$plan->id, $childPlan->id],
            array_column($homePage->inertiaProps('items.items'), 'key'),
        );
        $this->get(route('chats.plans', ['inbox' => $elsewhere]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('dock.items', 1)
            ->has('items.items', 0)
            ->reloadOnly('items', fn (AssertableInertia $reload) => $reload->has('items.items', 0)));

        $transfer = new TransferRecordCommand($reference->toText(), $second->actorId());
        $this->asActor($first, fn (): mixed => $this->dispatch($transfer));

        $this->get(route('chats.plans', ['inbox' => $home]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 1)
            ->where('items.items.0.key', $childPlan->id));
        $this->get(route('chats.plans', ['inbox' => $elsewhere]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 1)
            ->where('items.items.0.key', $plan->id));
    }

    public function test_a_user_plan_created_outside_a_chat_can_be_docked_without_entering_the_tab(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Roadmap')));
        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Plan::class, $plan->id));

        $this->get(route('chats.plans', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('dock.items', 1)
            ->has('items.items', 0));
    }

    #[WritesRecords('599 additional agents to prove the plan list never enumerates the family')]
    public function test_the_plan_of_the_last_of_six_hundred_agents_costs_no_more_than_the_plan_of_one(): void
    {
        $user = $this->actor();
        [$main, $last] = $this->assignedFamily();
        $home = $this->openInbox('Home', [$user, $main])->id;
        $this->travel(1)->minute();
        DB::table('agents')->where('id', $last->id)->update(['number' => 11000, 'created_at' => now()]);

        $command = new CreatePlanCommand(CreatePlanData::new(title: 'Roadmap'));
        $plan = $this->asActor($last, fn (): PlanResource => $this->dispatch($command));
        $before = $this->queriesForPlanTab($home, $plan->id);

        $this->addEarlierAgents($last);

        $this->assertLessThanOrEqual($before, $this->queriesForPlanTab($home, $plan->id));
    }

    /**
     * Adds 599 siblings older than the plan's owner.
     */
    #[WritesRecords('599 agents, more than a test has time to make')]
    private function addEarlierAgents(AgentResource $last): void
    {
        $template = (array) DB::table('agents')->where('id', $last->id)->sole();
        $createdAt = now()->subMinute();
        $rows = [];

        foreach (range(10001, 10599) as $number) {
            $rows[] = [
                ...$template,
                'id' => (string) Str::ulid($createdAt),
                'actor_id' => (string) Str::ulid(),
                'number' => $number,
                'created_at' => $createdAt,
            ];
        }

        DB::table('agents')->insert($rows);
    }

    /**
     * Counts the queries to show the given plan alone in its chat tab.
     */
    private function queriesForPlanTab(string $inboxId, string $planId): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get(route('chats.plans', ['inbox' => $inboxId]));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 1)
            ->where('items.items.0.key', $planId));

        return count($queries);
    }

    /**
     * A chat of the signed-in user with a plan docked in it; gives the chat's id and the id of its record.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $this->workInRun($user, $chatId);
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Roadmap', brief: 'All of it.')));

        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Plan::class, $plan->id));

        return [$chatId, $plan->id];
    }
}
