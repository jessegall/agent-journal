<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\TransactionLock;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Exceptions\StackBusy;
use App\Engine\States\StackLock;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StackLock::class)]
final class StackLockTest extends EngineTestCase
{
    /**
     * What Postgres gives when a lock was not free in time.
     */
    private const string LOCK_NOT_AVAILABLE = '55P03';

    public function test_another_process_waits_while_a_command_on_the_stack_has_not_committed(): void
    {
        $this->actor();

        $actor = $this->newRecordActor();

        $this->dispatch(new PushRootStatesCommand($actor->actorId()));

        $database = $this->secondConnection();

        $database->beginTransaction();

        $database->statement("SET LOCAL lock_timeout = '50ms'");

        try {
            new StackLock($database)->acquire($actor);

            $this->fail();
        } catch (QueryException $refused) {
            $this->assertSame(self::LOCK_NOT_AVAILABLE, $refused->getCode());
        } finally {
            $database->rollBack();
        }
    }

    public function test_a_few_calls_wait_and_the_next_one_is_asked_to_come_again(): void
    {
        $actor = $this->strangerActor();
        $database = $this->secondConnection();

        $database->beginTransaction();

        new StackLock($database)->acquire($actor);

        foreach (range(1, StackLock::WAITING_LIMIT) as $place) {
            TransactionLock::named($database, "actor-stack-place:{$actor->actorId()}:{$place}")->acquire();
        }

        try {
            $this->app->make(StackLock::class)->acquireAsOneOfFew($actor);

            $this->fail();
        } catch (StackBusy $busy) {
            $this->assertSame(Response::HTTP_SERVICE_UNAVAILABLE, $busy->getStatusCode());
        } finally {
            $database->rollBack();
        }

        $this->app->make(StackLock::class)->acquireAsOneOfFew($actor);
    }

    public function test_a_wait_ends_when_the_lock_is_not_free_in_time(): void
    {
        $database = $this->secondConnection();

        $database->beginTransaction();

        TransactionLock::named($this->connection(), 'a-lock')->acquire();

        $this->assertFalse(TransactionLock::named($database, 'a-lock')->acquireWithin(1));

        $database->rollBack();
        $database->beginTransaction();

        $this->assertTrue(TransactionLock::named($database, 'a-free-lock')->acquireWithin(1));
        $this->assertSame('0', $database->selectOne('show lock_timeout')->lock_timeout);

        $database->rollBack();
    }

    public function test_the_stack_of_another_actor_is_free(): void
    {
        $this->actor();

        $actor = $this->newRecordActor();
        $database = $this->secondConnection();

        $this->connection()->statement("SET LOCAL lock_timeout = '50ms'");

        $database->beginTransaction();

        new StackLock($database)->acquire($this->strangerActor());

        $this->dispatch(new PushRootStatesCommand($actor->actorId()));

        $database->rollBack();

        $this->assertDatabaseHas('actor_frames', ['actor_id' => $actor->actorId()]);
    }

    /**
     * A new actor, which has a stack of states.
     */
    private function newRecordActor(): Actor
    {
        return $this->newActor();
    }

    /**
     * An actor whose stack no command of this test touched.
     */
    private function strangerActor(): Actor
    {
        return new class implements Actor
        {
            private string $id;

            public function __construct()
            {
                $this->id = (string) Str::ulid();
            }

            #[Override]
            public function actorId(): string
            {
                return $this->id;
            }

            #[Override]
            public function name(): string
            {
                return 'Stranger';
            }
        };
    }

    /**
     * The connection the test and its commands work on.
     */
    private function connection(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection();
    }

    /**
     * A connection of its own to the same database, as another process has.
     */
    private function secondConnection(): Connection
    {
        $databases = $this->app->make(DatabaseManager::class);

        $config = [
            ...$this->connection()->getConfig(),
            'name' => 'another-process',
        ];

        $second = $databases->build($config);

        $this->beforeApplicationDestroyed(static fn () => $second->disconnect());

        return $second;
    }
}
