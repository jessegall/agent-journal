<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Chat\Listeners\ShowAgentChange;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Commands\MoveBusyTurn\MoveBusyTurnCommand;
use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\MoveBusyTurnData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Turns\StartRecorder;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowAgentChange::class)]
final class ShowAgentChangeTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The model and effort the agent ran on before.
     */
    private const array FIRST = ['gpt-6-luna', 'low'];

    private string $accountId;

    private AgentResource $agent;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agent is only written to here, and never started.
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();

        $this->accountId = $this->codexAccount('Agents');
        $this->agent = $this->agentOn($this->accountId);

        $this->chatId = $this->openInbox('Bike shop', [$user, $this->agent])
            ->id;

        $this->choose(...self::FIRST);
    }

    public function test_an_agent_that_never_ran_shows_no_change(): void
    {
        $this->choose('gpt-6.2-sol', 'high');

        $this->assertNull($this->shownChange());
    }

    public function test_a_busy_turn_says_in_one_line_what_it_goes_on_with_and_the_choice_of_the_agent_stays(): void
    {
        $busy = new UsedChoiceData($this->accountId, 'codex', 'gpt-6.2-sol', 'low');
        $next = new UsedChoiceData($this->accountId, 'codex', 'gpt-6.1-terra', 'low');

        $move = new MoveBusyTurnData($this->chatId, $busy, $next);

        $this->dispatch(new MoveBusyTurnCommand($this->agent->id, $move));

        $marks = ChatMark::query()->get()->map(static fn (ChatMark $mark): string => json_encode($mark->toArray()));

        $this->assertCount(1, $marks);
        $this->assertStringContainsString('Sol 6.2', $marks->sole());
        $this->assertStringContainsString('Terra 6.1', $marks->sole());
        $this->assertNull($this->shownChange());
    }

    public function test_a_try_on_the_same_model_says_that_it_tries_again(): void
    {
        $busy = new UsedChoiceData($this->accountId, 'codex', 'gpt-6.2-sol', 'low');

        $this->dispatch(new MoveBusyTurnCommand($this->agent->id, new MoveBusyTurnData($this->chatId, $busy, $busy)));

        $mark = json_encode(ChatMark::query()->sole()->toArray());

        $this->assertStringContainsString('Trying again', $mark);
        $this->assertStringNotContainsString('Switched to', $mark);
    }

    #[DataProvider('choices')]
    public function test_a_choice_stands_in_the_chat_until_the_agent_runs_on_it(
        string $model,
        string $effort,
        string $text,
    ): void {
        $this->runTurn();

        $this->choose($model, $effort);

        $change = $this->shownChange();

        $this->assertSame([$text, 'queued', 'Queued'], [$change['text'], $change['state'], $change['label']]);

        $this->choose(...self::FIRST);

        $this->assertNull($this->shownChange());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function choices(): array
    {
        return [
            'another model' => ['gpt-6.2-sol', 'low', 'Model · Sol 6.2'],
            'another effort' => ['gpt-6-luna', 'high', 'Effort · High'],
            'another model and effort' => ['gpt-6.2-sol', 'high', 'Model · Sol 6.2 · High'],
        ];
    }

    public function test_another_account_comes_first_in_the_words(): void
    {
        $this->runTurn();

        $this->accountId = $this->codexAccount('Studio');

        $this->choose('gpt-6.2-sol', 'low');

        $this->assertSame('Account · Studio · Sol 6.2', $this->shownChange()['text']);
    }

    public function test_a_used_up_account_is_left_with_the_moment_it_has_usage_again_and_no_written_time(): void
    {
        $this->runTurn();

        $resetsAt = CarbonImmutable::now()->addDays(2)->startOfSecond();
        $limit = UsageLimitData::ofReport(300, 100, $resetsAt->getTimestamp());

        $this->dispatch(new RecordUsageLimitsCommand($this->accountId, RecordUsageLimitsData::new([$limit])));

        $claude = $this->heldAccount(new ClaudeAccountProvider(), 'Studio');

        $this->domain(AgentsApi::class)->switchAccount($this->agent->id, $claude, 'haiku', 'low');

        $change = $this->shownChange();

        $this->assertTrue($resetsAt->equalTo(CarbonImmutable::parse($change['usedUpUntil'])));
        $this->assertStringNotContainsString($resetsAt->format('H:i'), $change['text']);
    }

    public function test_the_change_says_that_the_agent_starts_on_it_and_why_it_could_not(): void
    {
        $this->runTurn();

        $this->choose('gpt-6.2-sol', 'low');

        $starts = $this->app->make(StartRecorder::class);

        $starts->begin($this->agent->actorId, $this->chatId, [StartStep::StartDriver]);

        $this->assertSame('starting', $this->shownChange()['state']);

        $failure = StartFailureData::from([
            'reason' => 'The account is signed out.',
            'isSignInNeeded' => true,
        ]);

        $starts->fail($this->agent->actorId, $this->chatId, $failure);

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentBar.change.state', 'failed')
            ->where('agentBar.change.label', 'Signed out')
            ->where('agentBar.change.action.label', 'Sign in')
            ->where('agentStarts', null));
    }

    public function test_once_the_agent_runs_on_it_the_change_stands_above_the_message_it_was_first_used_for(): void
    {
        $this->runTurn();

        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($this->chatId, 'Is the shop open?');

        $this->travel(1)->minutes();

        $this->choose('gpt-6.2-sol', 'low');

        $message = $inboxes->send($this->chatId, 'Fix both on the order page.');

        $this->travel(5)->seconds();

        $this->runTurn(new Some($message->id));

        $items = $this->get("/chats/{$this->chatId}")->inertiaProps('entries.items');

        $this->assertSame(
            ['Is the shop open?', 'Model · Sol 6.2', 'Fix both on the order page.'],
            array_column($items, 'text'),
        );

        $this->assertSame(['agent-change', 'ready'], [$items[1]['type'], $items[1]['change']['state']]);
        $this->assertNull($this->shownChange());
    }

    /**
     * Has the agent go on with the model and effort from its next turn on.
     */
    private function choose(string $model, string $effort): void
    {
        $this->domain(AgentsApi::class)->switchAccount($this->agent->id, $this->accountId, $model, $effort);
    }

    /**
     * Has the agent run a turn on what it is on now.
     *
     * @param  Option<string>  $messageId  the first message the turn is about
     */
    private function runTurn(Option $messageId = new None()): void
    {
        $choice = UsedChoiceData::ofAgent($this->domain(AgentsApi::class)->findOrFailById($this->agent->id));

        $this->dispatch(new RecordUsedChoiceCommand($this->agent->id, $choice, $this->chatId, $messageId));
    }

    /**
     * The change the page shows that the agent does not run on yet.
     *
     * @return array<string, mixed>|null
     */
    private function shownChange(): array|null
    {
        return $this->get("/chats/{$this->chatId}")->inertiaProps('agentBar.change');
    }
}
