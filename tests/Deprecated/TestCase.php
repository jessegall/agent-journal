<?php

declare(strict_types=1);

namespace Tests\Deprecated;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\CommittedListenerFailureReporter;
use App\Deprecated\Bus\Contracts\GuardedCommandBus;
use App\Deprecated\Bus\Contracts\OuterTransactionOwner;
use App\Deprecated\Bus\LaravelCommandBus;
use App\Deprecated\Bus\OutsideCommandAllowance;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Processes\OutputRecorder;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Database\Seeders\DatabaseSeeder;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Database\Seeder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\WithCachedConfig;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\PendingCommand;
use Illuminate\Testing\TestResponse;
use Illuminate\Translation\Translator;
use Laravel\Fortify\Features;
use PDO;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Tests\Deprecated\Support\Bus\CommandAllowance;
use Tests\Deprecated\Support\Bus\RecordedListenerFailureSink;
use Tests\Deprecated\Support\Bus\RefusingCommandBus;
use Tests\Deprecated\Support\Bus\RegisteredOuterTransaction;
use Tests\Deprecated\Support\Console\PendingAppCommand;
use Tests\Deprecated\Support\DomainLoadGuard;
use Tests\Deprecated\Support\Exceptions\BusUsedInUnitTest;
use Tests\Deprecated\Support\Exceptions\DatabaseUsedWithoutHookDatabase;
use Tests\Deprecated\Support\Exceptions\HttpUsedInUnitTest;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\Storage\TestStorage;
use Tests\Deprecated\Support\TestProjectFactory;
use Tests\Deprecated\Support\TimeLimits\Exceptions\TestTimedOut;
use Tests\Deprecated\Support\TimeLimits\TestAlarm;
use Tests\Deprecated\Support\UnitTestClass;
use Throwable;

/**
 * Every feature test's base: the configuration files are read once per process and kept, as Laravel's own
 * WithCachedConfig does, so a test's boot loads none of them again.
 */
abstract class TestCase extends BaseTestCase
{
    use WithCachedConfig;

    /**
     * Folder lists no test writes, so a test reads none of the machine's own until it names its folders.
     */
    private const array NO_FOLDER_LISTS = [
        'project-exports.list' => 'storage/framework/testing/no-bound-exports.list',
        'project-exports.asked' => 'storage/framework/testing/no-asked-exports.list',
        'project-exports.refusal' => 'storage/framework/testing/no-export-refusal.txt',
        'project-exports.machine_id' => 'storage/framework/testing/no-machine-id',
        'project-exports.installation_root' => 'storage/framework/testing/no-installation-root.txt',
        'journal.installation.faults' => 'storage/framework/testing/installation/faults.json',
        'journal.accounts.agent_user' => 10001,
        'journal.installation.update' => 'storage/framework/testing/installation/update.json',
        'journal.installation.service_logs' => 'storage/framework/testing/installation/service-logs',
    ];

    /**
     * @var array<string, class-string<Model>> the morph map from before this test's application booted, so neither the
     *                                         fixture domains it boots nor the types it adds outlive it
     */
    private array $applicationMorphMap = [];

    /**
     * The journal this test arranges, acts on and asserts against, made anew with each application.
     */
    protected TestJournal $journal;

    private RecordedListenerFailureSink $listenerFailures;

    protected function setUp(): void
    {
        $this->applicationMorphMap = Relation::morphMap();

        parent::setUp();
        $this->app->terminating($this->app->forgetScopedInstances(...));

        Http::preventStrayRequests();
        $this->serveCredentialServiceHere();
        $this->withoutVite();
        $this->app->make(Translator::class)->addNamespace('tests', base_path('tests/Deprecated/Fixtures/AgentTexts/lang'));
        $this->beforeApplicationDestroyed(fn () => $this->closeConnections());
        $this->keepRootFoldersApart();
    }

    /**
     * The credential service runs in this same application in a test: each request the app sends to its socket is
     * answered by the service's own route, so its real operations seal, open and read GitHub's recordings.
     */
    private function serveCredentialServiceHere(): void
    {
        Http::fake(['credentials/credentials/*' => $this->credentialServiceResponse(...)]);
    }

    private function credentialServiceResponse(ClientRequest $sent): PromiseInterface
    {
        $path = (string) parse_url($sent->url(), PHP_URL_PATH);
        $request = Request::create($path, 'POST', $sent->data(), server: ['HTTP_ACCEPT' => 'application/json']);
        $before = $this->heldScopedObjects();
        $response = $this->app->make(HttpKernel::class)->handle($request);
        $this->forgetScopedObjectsSince($before);

        return Http::response($this->bodyOf($response), $response->getStatusCode(), $response->headers->all());
    }

    /**
     * The names of the scoped objects the container holds now.
     *
     * @return list<string>
     */
    private function heldScopedObjects(): array
    {
        $container = $this->app;
        $scoped = (fn (): array => $this->scopedInstances)->call($container);
        $held = (fn (): array => array_keys($this->instances))->call($container);

        return array_values(array_intersect($held, $scoped));
    }

    /**
     * Ends the scoped objects a call to the credentials server made, as that server's own request would: the next
     * call starts with none of them, and the test's own scoped objects stay.
     *
     * @param  list<string>  $before
     */
    private function forgetScopedObjectsSince(array $before): void
    {
        foreach (array_diff($this->heldScopedObjects(), $before) as $name) {
            $this->app->forgetInstance($name);
        }
    }

    private function bodyOf(SymfonyResponse $response): string
    {
        ob_start();
        $response->sendContent();

        return (string) ob_get_clean();
    }

    /**
     * A listener that failed on a committed fact fails the test, unless the test expected that failure.
     */
    protected function assertPostConditions(): void
    {
        parent::assertPostConditions();

        $this->listenerFailures->assertAllExpected();
    }

    /**
     * Points the process-output and uploads root folders at folders of this worker's own, so a run one parallel worker
     * cleans up or fills never changes what another worker's admission reads, and no test writes the machine's uploads.
     */
    private function keepRootFoldersApart(): void
    {
        $token = getenv('TEST_TOKEN') ?: 'alone';

        foreach ([RootFolder::ProcessOutput, RootFolder::Uploads] as $rootFolder) {
            $folder = sys_get_temp_dir()."/journal-{$rootFolder->value}-{$token}";
            File::ensureDirectoryExists($folder, $rootFolder->folderMode());
            config([$rootFolder->rootSetting() => (string) realpath($folder)]);
        }

        // The folders the journal asks the updater to make are listed in a file of the test's own, never the
        // installation's, so no test makes the updater make or bind a folder.
        $managed = TestStorage::temporaryFile('managed', 'list');
        config(['project-exports.managed' => $managed]);

        $this->app->forgetInstance(FileService::class);
        Storage::forgetDisk(OutputRecorder::DISK);
    }

    /**
     * Lets the test seed, owns its outer transaction and records its listener failures, before any trait's own setUp
     * writes rows, sends commands or builds the publication that hands those failures on.
     *
     * @return array<class-string, class-string>
     */
    protected function setUpTraits(): array
    {
        $this->allowSeedingOutsideCommands();
        $this->app->singleton(RegisteredOuterTransaction::class);
        $this->app->alias(RegisteredOuterTransaction::class, OuterTransactionOwner::class);
        // One recorder for the whole test, kept when a request of the test forgets the scoped instances.
        $this->listenerFailures = $this->app->make(RecordedListenerFailureSink::class);
        $this->app->bind(CommittedListenerFailureReporter::class, fn () => $this->listenerFailures);

        return parent::setUpTraits();
    }

    /**
     * Runs each seeder as the test's own seeding, which may write outside a command, never through the seed command,
     * which the test runs as the app runs it.
     *
     * @param  class-string<Seeder>|list<class-string<Seeder>>  $class
     */
    public function seed($class = DatabaseSeeder::class): static
    {
        foreach ((array) $class as $seeder) {
            $this->app->make($seeder)->setContainer($this->app)->__invoke();
        }

        return $this;
    }

    /**
     * Lets the test's own code seed rows outside a command; every way into the app (a request, an artisan command,
     * a command or a hook the journal sends) still refuses such a write, as the running app does.
     */
    protected function allowSeedingOutsideCommands(): void
    {
        $this->app->make(OutsideCommandAllowance::class)->allow();
    }

    /**
     * Rolls back what a test left open on any connection and closes each, after Laravel's own rollback: a failed
     * test's exception keeps its connection alive through the trace, and an open transaction there would hold the
     * locks the next test's table cleanup waits for.
     */
    /**
     * Fakes the named business events and keeps Eloquent's own events real, so the event unit still captures each
     * save; a bare Event::fake() would fake those too.
     */
    protected function fakeBusinessEvents(string ...$events): void
    {
        Event::fake($events);
    }

    protected function closeConnections(): void
    {
        foreach ($this->app->make(DatabaseManager::class)->getConnections() as $connection) {
            $pdo = $connection->getRawPdo();

            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $connection->disconnect();
        }
    }

    /**
     * The alarm stops before the cleanup, so a slow test still empties the rows it committed; the morph map is static
     * and outlives the application, so a test's fixture types leave with it.
     */
    protected function tearDown(): void
    {
        if (TestAlarm::isAvailable()) {
            TestAlarm::disarm();
        }

        Relation::morphMap($this->applicationMorphMap, false);

        parent::tearDown();
        DomainLoadGuard::release();
        TestStorage::clearTestFiles();
    }

    /**
     * A test that ran out of time fails as the timeout, even when its own code caught the timeout and failed on
     * something else, such as an assertThrows that expected another exception.
     */
    protected function onNotSuccessfulTest(Throwable $failure): never
    {
        if (TestAlarm::hasRung() && ! $failure instanceof TestTimedOut) {
            TestAlarm::throwTimeout();
        }

        parent::onNotSuccessfulTest($failure);
    }

    /**
     * The application with only the domains this test case boots: none for a core test, so no domain receives or
     * answers core's events; a domain's test case boots that domain and the domains it requires. A class of any other
     * domain refuses to load.
     */
    public function createApplication(): Application
    {
        DomainLoadGuard::boot(static::bootedDomains());
        $booted = implode(',', static::bootedDomains());
        $_SERVER[DomainRegistry::BOOTED_DOMAINS] = $booted;
        putenv(DomainRegistry::BOOTED_DOMAINS.'='.$booted);

        return parent::createApplication();
    }

    /**
     * The domains this test case boots; a core test boots none.
     *
     * @return list<class-string<Domain>>
     */
    protected static function bootedDomains(): array
    {
        return [];
    }

    /**
     * Creates the application and, before any trait sets up, stops every query of a class without RefreshHookDatabase
     * and gives the test its journal for that application.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        if (! in_array(RefreshHookDatabase::class, class_uses_recursive(static::class), true)) {
            $this->refuseQueries($this->app->make(DatabaseManager::class));
        }

        if (UnitTestClass::is(static::class)) {
            $this->refuseBus();
        }

        // The suite never reads the machine's own folder lists: each test starts with no bound, asked or refused folder.
        $this->app['config']->set(self::NO_FOLDER_LISTS);

        $this->journal = new TestJournal($this->app, $this);
    }

    /**
     * Sends the request into the application; a unit test is refused, since a route test is where a request belongs.
     *
     * @param  string  $method
     * @param  string  $uri
     * @param  array<string, mixed>  $parameters
     * @param  array<string, string>  $cookies
     * @param  array<string, mixed>  $files
     * @param  array<string, mixed>  $server
     * @param  string|null  $content
     * @return TestResponse<Response>
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if (UnitTestClass::is(static::class)) {
            throw HttpUsedInUnitTest::by(static::class);
        }

        $this->app->forgetScopedInstances();

        try {
            return $this->app->make(CommandAllowance::class)->forbidDuring(
                fn () => parent::call($method, $uri, $parameters, $cookies, $files, $server, $content),
            );
        } finally {
            $guard = $this->app->make(AuthFactory::class)->guard();
            $signedIn = $guard->hasUser() ? $guard->user() : null;
            $this->journal->reselect();

            if ($signedIn !== null && $guard->user() !== $signedIn) {
                $guard->setUser($signedIn);
            }
        }
    }

    /**
     * The artisan command a test runs, refusing writes outside a command when it runs, as the running app does.
     *
     * @param  string  $command
     * @param  array<string, mixed>  $parameters
     */
    public function mockArtisan($command, $parameters = []): PendingCommand
    {
        return new PendingAppCommand($this, $this->app, $command, $parameters);
    }

    /**
     * Runs the artisan command with writes outside a command refused, as the running app does.
     *
     * @param  string  $command
     * @param  array<string, mixed>  $parameters
     */
    public function realArtisan($command, $parameters = []): int
    {
        return $this->app->make(CommandAllowance::class)->forbidDuring(
            fn () => parent::realArtisan($command, $parameters),
        );
    }

    /**
     * The installation's own project, which an agent a test makes belongs to.
     */
    protected function localProject(): Project
    {
        return TestProjectFactory::local();
    }

    protected function skipUnlessFortifyHas(string $feature, string|null $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Ends every command a unit test would run on the bus with a refusal, under each name the bus is reached by.
     */
    private function refuseBus(): void
    {
        $refusing = new RefusingCommandBus(static::class);
        $this->app->instance(CommandBus::class, $refusing);
        $this->app->instance(GuardedCommandBus::class, $refusing);
        $this->app->bind(LaravelCommandBus::class, fn () => throw BusUsedInUnitTest::by(static::class));
    }

    /**
     * Refuses each statement before it runs, on the connections made so far and on every connection made later.
     */
    private function refuseQueries(DatabaseManager $database): void
    {
        $refuse = fn () => throw DatabaseUsedWithoutHookDatabase::by(static::class);

        foreach ($database->getConnections() as $connection) {
            $connection->beforeExecuting($refuse);
        }

        $this->app->make(Dispatcher::class)->listen(
            ConnectionEstablished::class,
            fn (ConnectionEstablished $event) => $event->connection->beforeExecuting($refuse),
        );
    }
}
