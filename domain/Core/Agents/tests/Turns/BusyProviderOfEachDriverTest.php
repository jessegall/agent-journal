<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Turns;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\PrintDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\ExecDriver;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\DriverProcessOptions;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Turns\BusyTurnChoices;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionAttribute;
use ReflectionMethod;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\StandIns\ClaudePrintStandIn;
use Tests\Support\StandIns\ClaudeStreamJsonStandIn;
use Tests\Support\StandIns\CodexAppServerStandIn;
use Tests\Support\StandIns\CodexExecStandIn;
use Tests\Support\StandIns\ProgramStandIn;
use Tests\Support\StandIns\ProviderCase;
use Tests\Support\StandIns\StandInLauncher;

/**
 * Each driver whose turns the journal runs answers a message although the provider of its first model is overloaded.
 */
#[TestSubject(BusyTurnChoices::class)]
final class BusyProviderOfEachDriverTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * How each driver the launcher runs on the machine of a user gets past an overloaded provider, by its key.
     */
    private const array ON_MACHINE = [
        'claude.local-print' => 'BusyProviderScriptTest: the launcher follows its stream',
        'claude.terminal' => 'LauncherScriptTest: Claude itself goes on with the next model',
        'codex.local-exec' => 'BusyProviderScriptTest: the launcher follows its stream',
        'codex.terminal' => 'WatchForFirstAnswerTest: Codex offers no other model there, so the chat says that no answer came',
    ];

    /**
     * @param  class-string<Driver>  $driver
     * @param  class-string<AccountProvider>  $provider
     * @param  string  $model
     */
    #[TestWith([AppServerDriver::class, CodexAccountProvider::class, 'gpt-6.2-sol'])]
    #[TestWith([ExecDriver::class, CodexAccountProvider::class, 'gpt-6.2-sol'])]
    #[TestWith([PrintDriver::class, ClaudeAccountProvider::class, 'opus'])]
    #[TestWith([StreamJsonDriver::class, ClaudeAccountProvider::class, 'opus'])]
    public function test_an_overloaded_first_model_never_keeps_the_message_waiting(
        string $driver,
        string $provider,
        string $model,
    ): void {
        Queue::fake([ReplyToMessage::class]);
        Sleep::fake(syncWithCarbon: true);

        $this->freezeSecond();

        $user = $this->actor();
        $data = CreateAgentData::new(driver: $driver, model: $model, effort: 'low');
        $agent = $this->dispatch(new CreateAgentCommand($this->heldAccount(new $provider(), 'Work'), $data));
        $inboxId = $this->openInbox('Talk', [$user, $agent])->id;
        $messageId = $this->domain(InboxesApi::class)->send($inboxId, 'Say apple.')->id;

        $caseOf = static fn (string $tried): ProviderCase => $tried === $model
            ? ProviderCase::Overloaded
            : ProviderCase::Answers;

        $launcher = new StandInLauncher(self::standInOf($driver, ?, $caseOf));

        $this->app->instance(DriverLauncher::class, $launcher);

        $began = CarbonImmutable::now();
        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);

        $this->asActor(
            $agent,
            static fn () => $runner->run($agent->actorId(), $inboxId, $settings, 'Say apple.', [$messageId => 1]),
        );

        $this->assertSame(['apple'], $this->bodiesWrittenBy($inboxId, $agent->actorId()));
        $this->assertLessThan(60, $began->diffInSeconds(CarbonImmutable::now()));
        $this->assertSame($model, Agent::query()->findOrFail($agent->id)->model->key());
    }

    public function test_every_driver_has_a_way_past_an_overloaded_provider(): void
    {
        $registry = $this->app->make(DriverRegistry::class);
        $method = new ReflectionMethod($this, 'test_an_overloaded_first_model_never_keeps_the_message_waiting');

        $answered = array_map(
            static fn (ReflectionAttribute $case): string => $case->getArguments()[0][0]::key(),
            $method->getAttributes(TestWith::class),
        );

        $this->assertEqualsCanonicalizing($registry->containerKeys(), $answered);
        $this->assertEqualsCanonicalizing($registry->machineKeys(), array_keys(self::ON_MACHINE));
    }

    /**
     * The models Claude itself may go on with, as the start names them.
     *
     * @return list<string>
     */
    private static function fallbackOf(DriverProcessOptions $start): array
    {
        $place = (int) array_search('--fallback-model', $start->arguments, true);

        return explode(',', $start->arguments[$place + 1]);
    }

    /**
     * What stands in for the program of the driver.
     *
     * @param  class-string<Driver>  $driver
     * @param  DriverProcessOptions  $start
     * @param  callable(string): ProviderCase  $caseOf
     */
    private static function standInOf(string $driver, DriverProcessOptions $start, callable $caseOf): ProgramStandIn
    {
        $onSilence = static function (): void {};

        if ($driver === AppServerDriver::class) {
            return new CodexAppServerStandIn($caseOf(...), $onSilence);
        }

        $place = (int) array_search('--model', $start->arguments, true);

        $model = $start->arguments[$place + 1];

        if ($driver === ExecDriver::class) {
            return new CodexExecStandIn($caseOf(...), $onSilence, $model);
        }

        if ($driver === PrintDriver::class) {
            return new ClaudePrintStandIn($caseOf(...), $onSilence, $model, self::fallbackOf($start));
        }

        return new ClaudeStreamJsonStandIn($caseOf(...), $onSilence, $model);
    }
}
