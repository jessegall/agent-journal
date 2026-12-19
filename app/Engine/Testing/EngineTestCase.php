<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\MessageCollector;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\AgentSessionResource;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Support\Testing\Fakes\EventFake;
use Override;

/**
 * The base of every test of the engine and of a domain built on it: a fresh database of the engine's domains, actors to
 * act as, the bus to run commands on, and the events a command raised.
 */
abstract class EngineTestCase extends TestCase
{
    use RefreshDatabase;

    private EventFake $events;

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
        $app = require dirname(__DIR__, 3).'/bootstrap/app.php';

        $app->afterBootstrapping(LoadConfiguration::class, $this->setBootedDomains(...));

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /**
     * The domains this test boots beside the enabled ones, such as a fixture domain; none by default. A domain is never
     * left out this way: the test database is migrated once for every test.
     *
     * @return list<class-string<Domain>>
     */
    protected function extraDomains(): array
    {
        return [];
    }

    /**
     * Adds the test's extra domains to the enabled ones once the configuration is loaded, before any domain is wired.
     */
    private function setBootedDomains(Application $app): void
    {
        $config = $app->make(Repository::class);

        $domains = [
            ...$config->get('journal.domains'),
            ...$this->extraDomains(),
        ];

        $config->set('journal.domains', $domains);
    }

    /**
     * The id of a new local account of a new actor, for an agent a test makes.
     */
    protected function accountId(): string
    {
        $providers = $this->app->make(AccountProviderRegistry::class)->all();
        $data = CreateLocalAccountData::from(['provider' => $providers[0]]);
        $command = new CreateLocalAccountCommand((string) Str::ulid(), $data);

        $this->current()->acting()->getOrCall($this->actor(...));

        return $this->dispatch($command)->id;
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
        $actorId = $actor instanceof Actor ? $actor->getKey() : $actor;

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
     * @param  Option<ProgramImageData>  $receipt
     * @return AgentSessionResource
     */
    protected function recordSession(
        Actor $actor,
        string $driver,
        string $providerSessionId,
        Option $receipt = new None(),
    ): AgentSessionResource {
        $run = new CreateDriverRunCommand(
            $actor->getKey(),
            'session',
            DriverRun::hashOf(Str::random()),
            driver: $driver,
            workingFolder: None::create(),
            programImage: $receipt,
        );

        $runId = $this->dispatch($run)->id;

        return $this->dispatch(new RecordAgentSessionCommand($actor->getKey(), $driver, $providerSessionId, $runId));
    }

    /**
     * Starts a run of the actor for the inbox, and puts it behind what follows, as a request of its program does.
     */
    protected function workInRun(Actor $actor, string $inboxId): DriverRun
    {
        $driver = $this->app->make(AccountProviderRegistry::class)->all()[0]->agentDriver();

        $command = new CreateDriverRunCommand(
            $actor->getKey(),
            $inboxId,
            DriverRun::hashOf(Str::random()),
            driver: $driver,
            workingFolder: None::create(),
        );

        $runId = $this->dispatch($command)->id;
        $run = DriverRun::query()->whereKey($runId)->firstOrFail();

        $this->app->make(CurrentRun::class)->enter($run);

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
        return $this->app->make(CommandBus::class)->dispatch($command);
    }

    /**
     * Records every event the bus sends from now on, for the raised assertions.
     */
    protected function recordEvents(): void
    {
        $this->events = Event::fake()->except([self::isModelEvent(...)]);

        // The bus took the event dispatcher when it was made; the next command is sent by a bus that records.
        $this->app->forgetInstance(CommandBus::class);
        $this->app->forgetInstance(Bus\CommandBus::class);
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
     * Whether the event is one of Eloquent's own, such as creating, which a model's hooks need to run.
     */
    private static function isModelEvent(string $event): bool
    {
        return str_starts_with($event, 'eloquent.');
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
        $this->recordedEvents()->assertDispatched($event, $matches);
    }

    /**
     * Asserts the event was sent exactly this many times.
     *
     * @param  class-string  $event
     * @param  int  $times
     */
    protected function assertRaisedTimes(string $event, int $times): void
    {
        $this->recordedEvents()->assertDispatchedTimes($event, $times);
    }

    /**
     * Asserts the event was not raised.
     *
     * @param  class-string  $event
     */
    protected function assertNotRaised(string $event): void
    {
        $this->recordedEvents()->assertNotDispatched($event);
    }

    /**
     * The events recorded, failing when recording has not started.
     */
    private function recordedEvents(): EventFake
    {
        return $this->events ?? self::fail('Call recordEvents() before asserting what was raised.');
    }
}
