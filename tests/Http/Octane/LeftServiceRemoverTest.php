<?php

declare(strict_types=1);

namespace Tests\Http\Octane;

use App\Engine\Bus\CommandBus;
use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Http\Octane\LeftServiceRemover;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\Request;
use Illuminate\Log\LogManager;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Str;
use Laravel\Octane\ApplicationFactory;
use Laravel\Octane\Testing\Fakes\FakeClient;
use Laravel\Octane\Testing\Fakes\FakeWorker;
use Override;
use ReflectionFunction;
use Tests\Http\Octane\Fixtures\LogLineAtOnce;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * One worker of the server serves several requests here, each in its own copy of the app the worker started with.
 */
#[TestSubject(LeftServiceRemover::class)]
final class LeftServiceRemoverTest extends EngineTestCase
{
    private FakeClient $client;

    private FakeWorker $worker;

    /**
     * Whether the app that is made now is that of the worker.
     */
    private bool $isWorkerApp = false;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->client = new FakeClient([]);
        $this->worker = new FakeWorker($this->factory(), $this->client);

        $this->beforeApplicationDestroyed($this->returnToTest(...));
    }

    public function test_a_job_runs_in_each_request_after_the_worker_logged_a_line_as_it_started(): void
    {
        $this->bootWorker(self::logLine(...));

        $this->request('one');
        $this->request('two');

        $this->assertLogged(['An extension was left out.', 'one', 'two']);
    }

    public function test_a_job_runs_after_the_server_made_a_bus_between_two_requests(): void
    {
        $this->bootWorker();

        $this->request('one');

        $this->worker->application()->make(Dispatcher::class);

        $this->request('two');

        $this->assertLogged(['one', 'two']);
    }

    public function test_nothing_the_worker_keeps_holds_a_service_of_one_request(): void
    {
        $this->bootWorker($this->makeEverythingKept(...));

        $this->request('one');

        $this->assertSame([], $this->scopedServicesKept());
    }

    /**
     * Starts the worker, which does this as soon as its app has booted.
     *
     * @param  ?Closure(Application): mixed  $atStart
     */
    private function bootWorker(Closure|null $atStart = null): void
    {
        $this->worker->boot();

        $app = $this->worker->application();

        if ($atStart !== null) {
            $atStart($app);
        }

        $app->make(Router::class)->get('/log/{line}', static function (string $line, CommandBus $commands): string {
            $commands->sendLeft(new LogLineAtOnce($line));

            return $line;
        });
    }

    /**
     * Logs a line as the journal does when it leaves out an extension.
     */
    private static function logLine(Application $app): void
    {
        $app->make(LogManager::class)->channel('journal')->warning('An extension was left out.');
    }

    /**
     * Has the worker make every service its providers share, and the log of the journal.
     */
    private function makeEverythingKept(Application $app): void
    {
        self::logLine($app);

        foreach ($app->getBindings() as $service => $binding) {
            if ($binding['shared'] && Str::startsWith($service, ['App\\', 'Domain\\'])) {
                $app->make($service);
            }
        }
    }

    /**
     * Has the worker serve a request that logs the line.
     */
    private function request(string $line): void
    {
        $this->client->requests = [Request::create("/log/{$line}")];

        $this->worker->run();

        $response = array_last($this->client->responses);

        if ($response->exception !== null) {
            throw $response->exception;
        }

        $this->assertSame([], $this->client->errors);
        $this->assertSame($line, $response->getContent());
    }

    /**
     * @param  list<string>  $lines
     */
    private function assertLogged(array $lines): void
    {
        $this->returnToTest();

        $this->assertEqualsCanonicalizing($lines, SystemLogEntry::query()->pluck('message')->all());
    }

    /**
     * Makes the app of the worker with the same set-up and database connection as the app of a test.
     */
    private function factory(): ApplicationFactory
    {
        return new class(base_path(), $this->workerApp(...)) extends ApplicationFactory
        {
            public function __construct(string $basePath, private readonly Closure $make)
            {
                parent::__construct($basePath);
            }

            #[Override]
            public function createApplication(array $initialInstances = []): Foundation\Application
            {
                $app = ($this->make)();

                foreach ($initialInstances as $name => $instance) {
                    $app->instance($name, $instance);
                }

                $app->loadDeferredProviders();

                return $this->warm($app);
            }
        };
    }

    /**
     * The app the worker starts with.
     */
    private function workerApp(): Foundation\Application
    {
        $this->isWorkerApp = true;

        return $this->createApplication();
    }

    #[Override]
    protected function prepareApplication(Foundation\Application $app): void
    {
        if ($this->isWorkerApp) {
            $database = $this->app->make('db');

            $app->afterBootstrapping(RegisterProviders::class, static fn () => $app->instance('db', $database));
        }
    }

    /**
     * Has everything outside the containers use the app of the test again.
     */
    private function returnToTest(): void
    {
        Container::setInstance($this->app);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->app->make('db')->setApplication($this->app);

        Model::setEventDispatcher($this->app->make('events'));
    }

    /**
     * Each scoped service that something the worker keeps between requests holds, with the way to it.
     *
     * @return list<string>
     */
    private function scopedServicesKept(): array
    {
        [$kept, $scoped] = $this->sharedByWorker();

        $ways = array_map(static fn (string $name): array => [$name, $kept[$name]], array_keys($kept));
        $seen = [];
        $found = [];

        while ($ways !== []) {
            [$way, $value] = array_pop($ways);

            if ($value instanceof Container || ! is_object($value) && ! is_array($value)) {
                continue;
            }

            if (is_object($value)) {
                if (isset($seen[spl_object_id($value)])) {
                    continue;
                }

                // Kept, so its id is never given to another object meanwhile.
                $seen[spl_object_id($value)] = $value;

                // One without a property has nothing of a request to keep.
                if (self::isOneOf($scoped, $value) && (array) $value !== []) {
                    $found[] = "{$way}: ".$value::class;

                    continue;
                }
            }

            foreach (self::heldBy($value) as $name => $held) {
                if (is_object($held) || is_array($held)) {
                    $ways[] = [$way.' > '.Str::afterLast((string) $name, "\0"), $held];
                }
            }
        }

        return $found;
    }

    /**
     * Whether the object stands under one of the names, which may be that of its parent or contract.
     *
     * @param  array<string, int>  $names
     * @param  object  $value
     * @return bool
     */
    private static function isOneOf(array $names, object $value): bool
    {
        $own = [$value::class => true, ...class_parents($value), ...class_implements($value)];

        return array_intersect_key($names, $own) !== [];
    }

    /**
     * What the app of the worker shares between requests by name, and the names of what it shares within one.
     *
     * @return array{array<string, mixed>, array<string, int>}
     */
    private function sharedByWorker(): array
    {
        $app = $this->worker->application();
        $read = static fn (): array => [$app->instances, $app->scopedInstances];

        [$instances, $names] = Closure::bind($read, null, Container::class)();

        $scoped = array_flip(array_filter($names, is_string(...)));

        return [array_diff_key($instances, $scoped), $scoped];
    }

    /**
     * What an array or object holds: its items or properties, or what a closure took along.
     *
     * @param  object|array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    private static function heldBy(object|array $value): array
    {
        if (! $value instanceof Closure) {
            return (array) $value;
        }

        $function = new ReflectionFunction($value);

        return [
            'this' => $function->getClosureThis(),
            ...$function->getClosureUsedVariables(),
        ];
    }
}
