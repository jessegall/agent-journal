<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Bus\MessageCollector;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainClassFacts;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\AgentSessionResource;
use App\Engine\Shell\Lines\HookProgram;
use App\Engine\States\StateTypeRegistry;
use App\Engine\Utils\Contracts\SharedSignals;
use App\Engine\Utils\Contracts\SharedValues;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\OpenDialogReader;
use App\Http\Requests\DialogRequest;
use App\Http\Screens\ChildScreenRegistry;
use App\Mcp\ToolIndex;
use App\Models\User;
use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Lottery;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\ReloadRequest;
use LogicException;
use Override;
use RuntimeException;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\Extensions\WalkedExtension;
use Tests\Support\Journal\EventRecorder;
use Tests\Support\Journal\TestedJournal;
use Tests\Support\QueryPlans\GrowingTables;
use Tests\Support\QueryPlans\PlanConnection;
use Tests\Support\QueryPlans\QueryPlanGuard;
use Tests\Support\TimeLimits\TestAlarm;
use Tests\Support\ToolAnswers\ListeningToolCaller;
use Tests\Support\ToolQueries\SentQueries;
use Throwable;

/**
 * The base of every test of the engine and of a domain built on it: a fresh database of the engine's domains, actors to
 * act as, the bus to run commands on, and the events a command raised.
 */
abstract class EngineTestCase extends TestCase
{
    use ForgetsSharedServices;
    use RefreshDatabase {
        beginDatabaseTransaction as beginLaravelDatabaseTransaction;
    }
    use RunsClockJobsUnattended;
    use SeedsHookEvents;

    /**
     * @var array<string, DomainClassFacts>
     */
    private static array $domainClassFacts = [];

    /**
     * What the journal of the test raised, and the rivers of events it takes.
     */
    protected TestedJournal $journal;

    /**
     * The form requests made for the request a test sent last.
     *
     * @var list<class-string<FormRequest>>
     */
    private array $madeRequests = [];

    /**
     * @var list<class-string<Domain>>
     */
    private array $leftOutDomains = [];

    /**
     * Explains each query the test runs, and fails the test when one reads a growing table without an index.
     */
    private QueryPlanGuard|null $planGuard = null;

    /**
     * Every test runs with exception handling off, so the real error shows; a test that asserts a handled answer turns
     * it on itself.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutExceptionHandling();
        $this->withoutVite();

        $this->forgetFormRequestsWithEachRequest();

        $this->journal = new TestedJournal($this->app, $this->installRecorder(...));

        // Read here, in the preparation, so the first test of a run does not pay for it within its limit.
        GrowingTables::read();

        $this->planGuard = new QueryPlanGuard();

        DB::listen($this->planGuard->listen(...));

        ListeningToolCaller::listenTo($this->app, static::class);

        $this->runClockJobsUnattended();

        $this->app->bind(DisplayDelivery::class, StrictDisplayDelivery::class);

        // The program that reads shell commands is no outside service: a test that plays those still has them read.
        $this->app->when(HookProgram::class)->needs(Factory::class)->give(static fn (): Factory => new Factory());

        // A served request draws lots to trim its log, which would add a query to one page and not to the next.
        Lottery::alwaysLose();

        $this->beforeApplicationDestroyed(static fn () => Lottery::determineResultNormally());

        // The names of the records are kept outside the application, so one a test adds would name records in the next.
        $this->beforeApplicationDestroyed(static fn () => Relation::morphMap([], merge: false));
    }

    /**
     * Fails the test for each query it ran that reads a growing table without an index, and then ends the test.
     */
    #[Override]
    protected function tearDown(): void
    {
        TestAlarm::armForChecks(static::class."::{$this->name()}");

        try {
            $this->failOnUnindexedReads();
        } finally {
            // The test itself is kept until the last one, and its queries hold the connection.
            $this->planGuard = null;

            parent::tearDown();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createApplication(): Application
    {
        /**
         * @var Application $app
         */
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';

        $app->afterBootstrapping(LoadConfiguration::class, $this->setBootedDomains(...));
        $app->afterBootstrapping(LoadConfiguration::class, self::runQueuedWorkAtOnce(...));

        WalkedExtension::boot($app);

        $app->afterBootstrapping(RegisterProviders::class, self::playRedis(...));
        $app->afterBootstrapping(RegisterProviders::class, self::reuseDomainClassFacts(...));

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /**
     * Fails the test when a query it ran reads a table that grows without an index.
     */
    private function failOnUnindexedReads(): void
    {
        $failures = $this->planGuard?->failures() ?? [];

        if ($failures === []) {
            return;
        }

        $advice = 'A table that grows is read without an index the condition can use. '
            .'Ask by an indexed column, or add the index:';

        $this->fail(implode("\n", [$advice, ...$failures]));
    }

    /**
     * Has each queue run its work at once, whatever the environment says, as that of an extension may say another.
     */
    private static function runQueuedWorkAtOnce(Application $app): void
    {
        $config = $app->make(Repository::class);

        $config->set('queue.default', 'sync');

        foreach (array_keys($config->get('queue.connections')) as $name) {
            $config->set("queue.connections.{$name}.driver", 'sync');
        }
    }

    /**
     * Has the cache of the tests give a number back as text, as Redis does, and keeps shared values in memory.
     */
    private static function playRedis(Application $app): void
    {
        $app->bind(SharedValues::class, ArraySharedValues::class);
        $app->bind(SharedSignals::class, ArraySharedSignals::class);

        $cache = $app->make(CacheManager::class);

        $cache->extend('array', static fn (): Cache\Repository => $cache->repository(new NumbersAsTextStore()));
    }

    /**
     * Reuses declarations for the configured domains while each app builds its own registry and services.
     */
    private static function reuseDomainClassFacts(Application $app): void
    {
        $domains = $app->make(Repository::class)->get('journal.domains');
        $key = implode("\n", $domains);
        $facts = self::$domainClassFacts[$key] ??= new DomainClassFacts();

        $app->instance(DomainClassFacts::class, $facts);
    }

    /**
     * Forgets what making the database left shared, as the first test of a process has the bus from the migrations, which
     * a later fake of the jobs would not reach.
     */
    protected function afterRefreshingDatabase(): void
    {
        $this->app->forgetScopedInstances();
    }

    /**
     * Keeps a complete PostgreSQL test database while the migration inputs agree.
     */
    protected function migrateDatabases(): void
    {
        $database = DB::connection();

        if ($database->getDriverName() !== 'pgsql') {
            parent::migrateDatabases();

            return;
        }

        $digest = HookDatabase::migrationDigest($this->app);

        if (HookDatabase::hasMigrationDigest($database, $digest)) {
            return;
        }

        HookDatabase::invalidateMigrationDigest($database);

        $result = $this->app->make(Kernel::class)->call('migrate:fresh', $this->migrateFreshUsing());

        if ($result !== 0) {
            throw new RuntimeException("The test database migration failed with exit code {$result}.");
        }

        HookDatabase::stampMigrationDigest($database, $digest);
    }

    /**
     * Prepares the planner while the migrated schema has no open test transaction.
     */
    public function beginDatabaseTransaction(): void
    {
        $database = DB::connection();

        if ($database->getDriverName() === 'pgsql') {
            PlanConnection::prepare($database);
        }

        $this->beginLaravelDatabaseTransaction();
    }

    /**
     * Runs the test. One that ran out of time fails as the timeout, also when the code it tests caught the timeout and
     * the test then failed on something else. The time limit a request got ends with the test, so it never cuts off a
     * later test in the same worker.
     *
     * @param  string  $methodName
     * @param  array<array-key, mixed>  $testArguments
     * @return mixed
     */
    #[Override]
    protected function invokeTestMethod(string $methodName, array $testArguments): mixed
    {
        try {
            return parent::invokeTestMethod($methodName, $testArguments);
        } catch (Throwable $failure) {
            if (TestAlarm::hasRung()) {
                TestAlarm::throwTimeout();
            }

            throw $failure;
        } finally {
            set_time_limit(0);
        }
    }

    /**
     * Fails a test in which a call of its tool sent more queries than it may.
     */
    #[Override]
    protected function assertPostConditions(): void
    {
        parent::assertPostConditions();

        $faults = $this->app->make(SentQueries::class)->faults();

        if ($faults !== []) {
            $this->fail(implode("\n", $faults));
        }
    }

    /**
     * Has every request a test sends make its form requests anew, as the server shares them only within one request.
     */
    private function forgetFormRequestsWithEachRequest(): void
    {
        $this->app->resolving(FormRequest::class, function (FormRequest $request): void {
            $this->madeRequests[] = $request::class;
        });

        $this->app->rebinding('request', function (Application $app): void {
            foreach ($this->madeRequests as $made) {
                $app->forgetInstance($made);
            }

            $this->madeRequests = [];

            $this->forgetSharedServices();
        });

        // A fake of the events puts another dispatcher in place, which a service made before would not have.
        $this->app->rebinding('events', fn () => $this->forgetSharedServices());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function instance($abstract, $instance): mixed
    {
        // A service made before would keep what stood here until now, which no request of the server does.
        $this->forgetSharedServices();

        return parent::instance($abstract, $instance);
    }

    /**
     * Fixture domains this test boots beside the enabled ones.
     *
     * @return list<class-string<Domain>>
     */
    protected function extraDomains(): array
    {
        return [];
    }

    /**
     * Selects what runs before the journal wires its domains, and preserves their schema for the shared database.
     */
    private function setBootedDomains(Application $app): void
    {
        $config = $app->make(Repository::class);

        $listed = $config->get('journal.domains');
        $reader = new NeededDomainReader($app);
        $domains = $reader->neededBy(static::class, $listed);
        $leftOut = array_diff($listed, $domains);

        $this->leftOutDomains = array_values($leftOut);

        $extra = $this->extraDomains();

        foreach ($extra as $domain) {
            $this->assertMayBootDomain($domain);
        }

        if ($this->leftOutDomains !== []) {
            $this->registerOtherMigrations($app);
        }

        $config->set('journal.domains', [...$domains, ...$extra]);

        $this->prepareApplication($app);
    }

    /**
     * Sets up what the providers of the application need before they register.
     */
    protected function prepareApplication(Application $app): void {}

    /**
     * Adds migration paths without booting the domains whose tables they create.
     */
    private function registerOtherMigrations(Application $app): void
    {
        $app->afterResolving('migrator', function (Migrator $migrator) use ($app): void {
            foreach ($this->leftOutDomains as $class) {
                $domain = $app->make($class);

                $migrator->path($domain->migrations());
            }
        });
    }

    /**
     * Refuses a listed domain left out of the selected test configuration.
     *
     * @param  class-string<Domain>  $domain
     * @return void
     */
    private function assertMayBootDomain(string $domain): void
    {
        if (in_array($domain, $this->leftOutDomains, true)) {
            throw new LogicException(static::class." cannot boot {$domain} outside its declared dependencies.");
        }
    }

    /**
     * Reads the enabled domains and what they hold anew, after the test changed which are enabled.
     */
    protected function restartDomains(): void
    {
        $this->app->forgetInstance(DomainRegistry::class);

        $this->forgetWhatDomainsGave();
    }

    /**
     * Forgets everything that was made from the domains, so it is made anew from those that are registered now.
     */
    protected function forgetWhatDomainsGave(): void
    {
        $this->app->forgetInstance(Journal::class);
        $this->app->forgetInstance(HandlerRegistry::class);
        $this->app->forgetInstance(StateTypeRegistry::class);
        $this->app->forgetInstance(ToolIndex::class);
        $this->app->forgetInstance(ChildScreenRegistry::class);

        $this->forgetApis();
        $this->forgetSharedServices();

        $this->runClockJobsUnattended();
    }

    /**
     * Forgets the Apis the request made, which hold the bus and the domains of that moment, so they are made anew. One a
     * test put in their place itself stays.
     */
    protected function forgetApis(): void
    {
        foreach (get_declared_interfaces() as $api) {
            if (! $this->app->resolved($api) || ! Reflector::of($api)->hasAttribute(Scoped::class)) {
                continue;
            }

            $bound = Reflector::of($api)->attribute(Bind::class)->concrete;

            if ($this->app->make($api)::class === $bound) {
                $this->app->forgetInstance($api);
            }
        }
    }

    /**
     * Runs the domain beside the others, as a journal that starts with it.
     *
     * @param  class-string<Domain>  $domain
     */
    protected function runDomain(string $domain): void
    {
        $this->assertMayBootDomain($domain);

        $config = $this->app->make(Repository::class);

        $config->set('journal.domains', [...$config->get('journal.domains'), $domain]);

        $this->restartDomains();
    }

    /**
     * The id of a new local account of a new actor, for an agent a test makes.
     */
    protected function accountId(): string
    {
        $providers = $this->app->make(AccountProviderRegistry::class)->all();
        $data = CreateLocalAccountData::new($providers[0]);
        $command = new CreateLocalAccountCommand((string) Str::ulid(), $data);

        $this->current()->acting()->getOrCall($this->actor(...));

        return $this->dispatch($command)->id;
    }

    /**
     * The id of a new shared account, which belongs to no actor, for an agent a test runs in the journal's container.
     */
    #[WritesRecords('an account no user signed in, as an install gives')]
    protected function sharedAccountId(): string
    {
        $accountId = $this->accountId();

        Account::query()->whereKey($accountId)->update(['actor_id' => null]);

        return $accountId;
    }

    /**
     * Nobody is signed in from now on, as for a visitor.
     */
    protected function signOut(): void
    {
        Auth::logout();

        Context::flush();
        Inertia::flushShared();
    }

    /**
     * A new signed-in user, acting from now on.
     */
    protected function actor(): Actor
    {
        $user = $this->newActor();

        $this->actingAs($user);

        $this->current()->actAs($user);

        return $user;
    }

    /**
     * Signs in a user who owns the journal.
     */
    protected function actingOwner(): Actor
    {
        return $this->makeOwner($this->actor());
    }

    /**
     * Makes the user an owner of the journal.
     *
     * @template TUser of Actor
     *
     * @param  TUser  $user
     * @return TUser
     */
    #[WritesRecords('the first owner, whom only the setup of a journal makes')]
    protected function makeOwner(Actor $user): Actor
    {
        User::query()->whereKey($user->actorId())->update(['is_owner' => true]);

        $this->app->make(JournalOwners::class)->forget();

        if ($user instanceof User) {
            $user->refresh();
        }

        return $user;
    }

    /**
     * Does the work as another actor, such as an agent beside the signed-in user, who acts again after it.
     *
     * @template TResult
     *
     * @param  Actor|string  $actor
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    protected function asActor(Actor|string $actor, Closure $work): mixed
    {
        $actorId = $actor instanceof Actor ? $actor->actorId() : $actor;

        return $this->current()->actingAs($actorId, $work);
    }

    /**
     * Keeps every sealed secret in memory instead of the credentials container, and gives the store to look into.
     */
    protected function fakeSecrets(): FakeSecretStorage
    {
        $secrets = new FakeSecretStorage();

        $this->app->instance(SecretStorage::class, $secrets);

        return $secrets;
    }

    /**
     * Records the actor's session on the driver as a turn does: from an open run of the driver, with the image
     * receipt it ran on, if any.
     *
     * @param  Actor  $actor
     * @param  class-string<Driver>  $driver
     * @param  string  $providerSessionId
     * @param  Option<DriverImageData>  $receipt
     * @param  Option<string>  $accountId  the account the turn ran on; a new one when it does not matter
     * @return AgentSessionResource
     */
    protected function recordSession(
        Actor $actor,
        string $driver,
        string $providerSessionId,
        Option $receipt = new None(),
        Option $accountId = new None(),
    ): AgentSessionResource {
        $run = new CreateDriverRunCommand(
            $actor->actorId(),
            'session',
            DriverRun::hashOf(Str::random()),
            driver: $driver,
            workingFolder: None::create(),
            driverImage: $receipt,
        );

        $runId = $this->dispatch($run)->id;

        $accountId = $accountId->getOrCall($this->accountId(...));
        $command = new RecordAgentSessionCommand($actor->actorId(), $driver, $providerSessionId, $runId, $accountId);

        return $this->dispatch($command);
    }

    /**
     * Starts a run of the actor for the inbox, and puts it behind what follows, as a request of its driver does.
     */
    protected function workInRun(Actor $actor, string $inboxId): DriverRun
    {
        $driver = $this->app->make(AccountProviderRegistry::class)->all()[0]->agentDriver();

        $command = new CreateDriverRunCommand(
            $actor->actorId(),
            $inboxId,
            DriverRun::hashOf(Str::random()),
            driver: $driver,
            workingFolder: None::create(),
        );

        $runId = $this->dispatch($command)->id;
        $run = DriverRun::query()->whereKey($runId)->firstOrFail();

        $this->app->make(CurrentRun::class)->enter($run->asResource());

        return $run;
    }

    /**
     * Who acts now.
     */
    protected function current(): CurrentActor
    {
        return $this->app->make(CurrentActor::class);
    }

    /**
     * A new user who does not act, such as a member or a stranger beside the acting one.
     */
    protected function newActor(): User
    {
        $user = new User();

        $user->name = 'Tester';
        $user->email = Str::ulid()->toBase32().'@example.com';
        $user->password = 'secret-words';

        $user->save();

        return $user;
    }

    /**
     * A domain class, to seed and read through as any other part does.
     *
     * @template TDomain of object
     *
     * @param  class-string<TDomain>  $domain
     * @return TDomain
     */
    protected function domain(string $domain): object
    {
        $this->forgetSharedServices();

        return $this->app->make($domain);
    }

    /**
     * Runs the command on the engine bus and gives back what it gives back.
     *
     * @template TReturn
     *
     * @param  Command<TReturn>  $command
     * @return TReturn
     */
    protected function dispatch(Command $command): mixed
    {
        $this->forgetSharedServices();

        return $this->app->make(CommandBus::class)->dispatch($command);
    }

    /**
     * Records every event the bus sends from now on, for the raised assertions, without running its listeners.
     */
    protected function recordEvents(): void
    {
        $this->journal->record();
    }

    /**
     * Puts a recorder in the place of the events, and makes what holds them anew.
     */
    private function installRecorder(bool $runsListeners): EventRecorder
    {
        $recorder = EventRecorder::install($runsListeners);

        // The bus took the event dispatcher when it was made; the next command is sent by a bus that records.
        $this->app->forgetInstance(CommandBus::class);
        $this->app->forgetInstance(Bus\CommandBus::class);
        $this->forgetApis();

        return $recorder;
    }

    /**
     * Runs seed work that changes records as a command would, and drops the events it raised, as a seed sends none.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    protected function seedAsCommand(Closure $work): mixed
    {
        $messages = $this->app->make(MessageCollector::class);

        $messages->open();

        try {
            return $work();
        } finally {
            $messages->clear();
        }
    }

    /**
     * Asserts the event was sent, once at least, and that it matches when a check is given.
     *
     * @template TEvent of object
     *
     * @param  class-string<TEvent>  $event
     * @param  Closure(TEvent): bool  $matches
     * @return void
     */
    protected function assertRaised(string $event, Closure $matches = static function (): bool {
        return true;
    }): void
    {
        $this->journal->assertRaised($event, $matches);
    }

    /**
     * Asserts the event was sent exactly this many times.
     *
     * @param  class-string  $event
     * @param  int  $times
     */
    protected function assertRaisedTimes(string $event, int $times): void
    {
        $this->journal->assertRaised($event, times: $times);
    }

    /**
     * Asserts the event was not raised.
     *
     * @param  class-string  $event
     */
    protected function assertNotRaised(string $event): void
    {
        $this->journal->assertRaised($event, times: 0);
    }

    /**
     * Reads the dialog over the page at the address, as the browser does when it opens, and hands the test what came back.
     *
     * @param  string  $url
     * @param  DialogReferenceData  $dialog
     * @param  Closure(AssertableInertia): mixed  $assert
     * @param  array<string, mixed>  $values  what the dialog sends with its read
     * @param  Option<string>|string|null  $only  the one value of the dialog it reads; the whole dialog without it
     * @return array<string, mixed> the values of the dialog
     */
    protected function assertDialog(string $url, DialogReferenceData $dialog, Closure $assert, array $values = [], Option|string|null $only = null): array
    {
        $response = $this->readDialog($url, $dialog, $values, Option::ensure($only));
        $page = AssertableInertia::fromTestResponse($response);

        $assert($page);

        return $response->inertiaProps(OpenDialogReader::VALUE_NAME);
    }

    /**
     * Asserts that the dialog does not open over the page at the address.
     */
    protected function assertDialogNotFound(string $url, DialogReferenceData $dialog): void
    {
        $this->withExceptionHandling()->readDialog($url, $dialog, [], new None())->assertNotFound();
    }

    /**
     * Reads the dialog, or one value of it, over the page at the address.
     *
     * @param  string  $url
     * @param  DialogReferenceData  $dialog
     * @param  array<string, mixed>  $values
     * @param  Option<string>  $only
     * @return TestResponse<Response>
     */
    private function readDialog(string $url, DialogReferenceData $dialog, array $values, Option $only): TestResponse
    {
        $page = AssertableInertia::fromTestResponse($this->get($url))->toArray();
        $named = $only->map(static fn (string $name): string => OpenDialogReader::VALUE_NAME.'.'.$name);
        $uri = $url.'?'.Arr::query($values);

        $value = $named->getOrElse(OpenDialogReader::VALUE_NAME);

        $headers = array_filter([
            DialogRequest::DIALOG => $dialog->key,
            DialogRequest::RECORD => $dialog->recordId->getOrElse(null),
        ]);

        return new ReloadRequest($uri, $page['component'], (string) $page['version'], $value)
            ->withCookies($this->defaultCookies)
            ->withHeaders($headers)();
    }
}
