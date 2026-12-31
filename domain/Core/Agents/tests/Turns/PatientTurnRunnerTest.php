<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Turns;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Enums\AgentWaitReason;
use Domain\Core\Agents\Enums\WaitNext;
use Domain\Core\Agents\Events\BusyTurnMoved;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ResumeCutOffTurn;
use Domain\Core\Agents\Jobs\TryTurnAgain;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Agents\Turns\PatientTurnRunner;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\StandIns\CodexAppServerStandIn;
use Tests\Support\StandIns\ProviderCase;
use Tests\Support\StandIns\StandInLauncher;

#[TestSubject(PatientTurnRunner::class)]
final class PatientTurnRunnerTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsInbox;

    private const string SOL = 'gpt-6.2-sol';

    private const string TERRA = 'gpt-6.1-terra';

    private AgentResource $agent;

    private string $inboxId;

    private string $messageId;

    /**
     * The model of each try, in order.
     *
     * @var list<string>
     */
    private array $tried = [];

    /**
     * Each wait the start of the agent showed.
     *
     * @var list<AgentWaitData>
     */
    private array $waits = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class, TryTurnAgain::class, ResumeCutOffTurn::class]);
        Sleep::fake(syncWithCarbon: true);

        $this->freezeSecond();

        $user = $this->actor();
        $data = CreateAgentData::new(driver: AppServerDriver::class, model: self::SOL, effort: 'low');

        $this->agent = $this->dispatch(new CreateAgentCommand($this->codexAccount('Work'), $data));
        $this->inboxId = $this->openInbox('Talk', [$user, $this->agent])->id;
        $this->messageId = $this->domain(InboxesApi::class)->send($this->inboxId, 'Say apple.')->id;
    }

    public function test_a_message_to_an_overloaded_model_is_answered_once_by_the_next_within_a_minute(): void
    {
        $this->recordEvents();

        $began = CarbonImmutable::now();

        $this->runTurnWith([self::SOL => ProviderCase::Overloaded]);

        $this->assertLessThan(60, $began->diffInSeconds(CarbonImmutable::now()));
        $this->assertSame(['apple'], $this->bodiesWrittenBy($this->inboxId, $this->agent->actorId()));
        $this->assertSame(self::TERRA, array_last($this->tried));
        $this->assertSame([self::SOL, self::TERRA], array_values(array_unique($this->tried)));
        $this->assertSame(self::SOL, Agent::query()->findOrFail($this->agent->id)->model->key());

        $this->assertRaised(
            BusyTurnMoved::class,
            static fn (BusyTurnMoved $moved): bool => $moved->busy->model === self::SOL
                && $moved->next->model === self::TERRA,
        );

        $this->assertSame(AgentWaitReason::ProviderBusy, $this->waits[0]->reason);
        $this->assertStringContainsString('Sol 6.2', $this->waits[0]->line);
        $this->assertSame(0, DriverRun::query()->notEnded()->count());
    }

    public function test_a_provider_that_answers_at_its_next_try_keeps_the_turn_on_its_model(): void
    {
        $this->runTurnWith([self::SOL => ProviderCase::OverloadedOnce]);

        $this->assertSame([self::SOL], $this->tried);
        $this->assertSame(['apple'], $this->bodiesWrittenBy($this->inboxId, $this->agent->actorId()));
    }

    public function test_another_account_takes_the_turn_once_every_model_of_the_first_is_busy(): void
    {
        $spareId = $this->codexAccount('Spare');

        $launcher = $this->runTurnWith([], function () use ($spareId): ProviderCase {
            $starts = $this->app->make(DriverLauncher::class)->starts;
            $isSpare = array_last($starts)->accountId->select($spareId)->isDefined();

            return $isSpare ? ProviderCase::Answers : ProviderCase::Overloaded;
        });

        $this->assertSame(self::SOL, array_last($this->tried));
        $this->assertSame($spareId, array_last($launcher->starts)->accountId->get());
        $this->assertNotSame($spareId, Agent::query()->findOrFail($this->agent->id)->account_id);
        $this->assertSame(['apple'], $this->bodiesWrittenBy($this->inboxId, $this->agent->actorId()));
    }

    public function test_when_nothing_answers_the_chat_says_so_and_the_message_is_tried_again_in_half_a_minute(): void
    {
        $this->runTurnWith([], static fn (): ProviderCase => ProviderCase::Overloaded);

        $this->assertSame([], $this->bodiesWrittenBy($this->inboxId, $this->agent->actorId()));
        $this->assertSame(AgentWaitReason::AllBusy, $this->shownWait()->reason);
        $this->assertSame(WaitNext::TriesEachHalfMinute, $this->shownWait()->next);

        $again = Queue::pushed(TryTurnAgain::class)->sole();

        $this->assertSame(TryTurnAgain::SECONDS_BETWEEN, $again->delay);

        $this->launchWith(static fn (): ProviderCase => ProviderCase::Answers);
        $this->app->call([$again, 'handle']);

        $this->assertSame(['apple'], $this->bodiesWrittenBy($this->inboxId, $this->agent->actorId()));
        $this->assertSame(self::SOL, array_last($this->tried));
        $this->assertCount(1, Queue::pushed(TryTurnAgain::class));
    }

    public function test_a_provider_that_says_nothing_is_named_within_ten_seconds_and_waited_for(): void
    {
        $this->runTurnWith([self::SOL => ProviderCase::Silent]);

        $this->assertSame([self::SOL], $this->tried);
        $this->assertSame(AgentWaitReason::ProviderSilent, $this->waits[0]->reason);
        $this->assertSame(WaitNext::KeepsWaiting, $this->waits[0]->next);
        $this->assertSame(['apple'], $this->bodiesWrittenBy($this->inboxId, $this->agent->actorId()));
    }

    #[TestWith([ProviderCase::OverloadedAfterWork])]
    #[TestWith([ProviderCase::GoneAfterWork])]
    public function test_a_turn_that_did_something_is_never_made_anew_but_goes_on_within_seconds(ProviderCase $case): void
    {
        $this->runTurnWith([self::SOL => $case]);

        $this->assertSame([self::SOL], $this->tried);
        $this->assertTrue(DriverRun::query()->sole()->is_to_go_on);
        $this->assertLessThanOrEqual(10, Queue::pushed(ResumeCutOffTurn::class)->sole()->delay);
    }

    /**
     * Runs the turn on the message with a provider that behaves so for each model, and answers for any other.
     *
     * @param  array<string, ProviderCase>  $cases
     * @param  (callable(string): ProviderCase)|null  $caseOf
     */
    private function runTurnWith(array $cases, callable|null $caseOf = null): StandInLauncher
    {
        $launcher = $this->launchWith($caseOf ?? static fn (string $model): ProviderCase => $cases[$model] ?? ProviderCase::Answers);

        $runner = $this->app->make(InboxTurnRunner::class);
        $actorId = $this->agent->actorId();
        $settings = $runner->settingsOf($actorId, $this->inboxId);

        $this->asActor(
            $this->agent,
            fn () => $runner->run($actorId, $this->inboxId, $settings, 'Say apple.', [$this->messageId => 1]),
        );

        return $launcher;
    }

    /**
     * Has every driver start on a stand-in from now on.
     *
     * @param  callable(string): ProviderCase  $caseOf
     */
    private function launchWith(callable $caseOf): StandInLauncher
    {
        $followed = function (string $model) use ($caseOf): ProviderCase {
            $this->tried[] = $model;

            return $caseOf($model);
        };

        $launcher = new StandInLauncher(
            fn (): CodexAppServerStandIn => new CodexAppServerStandIn($followed, $this->noteWait(...)),
        );

        $this->app->instance(DriverLauncher::class, $launcher);

        return $launcher;
    }

    /**
     * Notes what the start of the agent shows while the program is silent.
     */
    private function noteWait(): void
    {
        foreach (AgentStart::query()->forActor($this->agent)->option() as $start) {
            array_push($this->waits, ...StartProgressData::waitAmong($start->steps->items()));
        }
    }

    /**
     * What the start of the agent waits for now.
     */
    private function shownWait(): AgentWaitData
    {
        $start = AgentStart::query()->forActor($this->agent)->sole();

        return StartProgressData::waitAmong($start->steps->items())->get();
    }
}
