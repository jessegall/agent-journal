<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Listeners\ShowAgentChange;
use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Turns\StartRecorder;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ShowAgentChange::class)]
final class ShowAgentChangeTest extends EngineTestCase
{
    use SeedsAccounts;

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
        $this->chatId = $this->domain(InboxesApi::class)->create(label: 'Bike shop', members: [$user, $this->agent])->id;

        $this->choose(...self::FIRST);
    }

    public function test_an_agent_that_never_ran_shows_no_change(): void
    {
        $this->choose('gpt-6.2-sol', 'high');

        $this->assertNull($this->shownChange());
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
            'another model' => ['gpt-6.2-sol', 'low', 'Model · GPT-6.2 Sol'],
            'another effort' => ['gpt-6-luna', 'high', 'Effort · High'],
            'another model and effort' => ['gpt-6.2-sol', 'high', 'Model · GPT-6.2 Sol · High'],
        ];
    }

    public function test_another_account_comes_first_in_the_words(): void
    {
        $this->runTurn();

        $this->accountId = $this->codexAccount('Studio');

        $this->choose('gpt-6.2-sol', 'low');

        $this->assertSame('Account · Studio · GPT-6.2 Sol', $this->shownChange()['text']);
    }

    public function test_the_change_says_that_the_agent_starts_on_it_and_why_it_could_not(): void
    {
        $this->runTurn();
        $this->choose('gpt-6.2-sol', 'low');

        $starts = $this->app->make(StartRecorder::class);

        $starts->begin($this->agent->actorId, $this->chatId, [StartStep::StartDriver]);

        $this->assertSame('starting', $this->shownChange()['state']);

        $failure = StartFailureData::from(['reason' => 'The account is signed out.', 'isSignInNeeded' => true]);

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

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentBar.change', null)
            ->where('entries.items.0.text', 'Is the shop open?')
            ->where('entries.items.1.isBoundary', true)
            ->where('entries.items.1.agentChange.text', 'Model · GPT-6.2 Sol')
            ->where('entries.items.1.agentChange.state', 'ready')
            ->where('entries.items.2.text', 'Fix both on the order page.')
            ->has('entries.items', 3));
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
