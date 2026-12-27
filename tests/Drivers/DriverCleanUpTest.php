<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Concerns\CleansUpCopy;
use App\Engine\Drivers\CleanUp\Contracts\AgentCopy;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use App\Engine\Drivers\CleanUp\NoCopy;
use App\Engine\Drivers\CleanUp\Reasons\CopyUnread;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverRegistry;
use Mockery;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The clean-up every driver of the journal does after an agent, whatever place it works in.
 */
#[TestSubject(CleansUpCopy::class)]
final class DriverCleanUpTest extends EngineTestCase
{
    private const string ACTOR_ID = '01JACTORAAAAAAAAAAAAAAAAAA';

    public function test_every_driver_removes_a_copy_once_nothing_keeps_it(): void
    {
        $launcher = Mockery::spy(DriverLauncher::class);
        $this->app->instance(DriverLauncher::class, $launcher);

        $drivers = $this->drivers();

        foreach ($drivers as $driver) {
            $copy = Mockery::mock(AgentCopy::class);
            $copy->expects('blockers')->with(['lingering.txt'])->andReturn([]);
            $copy->expects('remove')->with(['lingering.txt']);

            $driver->cleanUp(self::ACTOR_ID, $copy, ['lingering.txt']);
        }

        $inContainer = array_filter($drivers, static fn (Driver $driver): bool => $driver::worksInAgentContainer());

        $launcher->shouldHaveReceived('stopAgentContainer')->with(self::ACTOR_ID)->times(count($inContainer));
    }

    public function test_no_driver_touches_anything_while_something_keeps_the_copy(): void
    {
        $launcher = Mockery::spy(DriverLauncher::class);
        $this->app->instance(DriverLauncher::class, $launcher);

        foreach ($this->drivers() as $driver) {
            $copy = Mockery::mock(AgentCopy::class);
            $copy->expects('blockers')->twice()->andReturn([new CopyUnread()]);
            $copy->expects('remove')->never();

            $this->assertFalse($driver->canCleanUp(self::ACTOR_ID, $copy)->isFree());

            try {
                $driver->cleanUp(self::ACTOR_ID, $copy);
                $this->fail($driver::key().' cleaned up a copy that is kept.');
            } catch (CleanUpRefused $refused) {
                $this->assertSame(new CopyUnread()->text(), $refused->getMessage());
            }
        }

        $launcher->shouldNotHaveReceived('stopAgentContainer');
    }

    public function test_force_asks_nothing_and_an_agent_without_a_copy_has_nothing_to_keep(): void
    {
        $this->app->instance(DriverLauncher::class, Mockery::spy(DriverLauncher::class));

        foreach ($this->drivers() as $driver) {
            $copy = Mockery::mock(AgentCopy::class);
            $copy->expects('removeByForce');

            $driver->forceCleanUp(self::ACTOR_ID, $copy);

            $this->assertTrue($driver->canCleanUp(self::ACTOR_ID, new NoCopy())->isFree());
        }
    }

    /**
     * Every driver of the journal.
     *
     * @return list<Driver>
     */
    private function drivers(): array
    {
        $registry = $this->app->make(DriverRegistry::class);

        return array_map(
            static fn (string $key): Driver => $registry->driverFor($registry->classOf($key)),
            $registry->keys(),
        );
    }
}
