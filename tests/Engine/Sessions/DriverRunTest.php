<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DriverRun::class)]
final class DriverRunTest extends EngineTestCase
{
    private const string INBOX_ID = '01jbbbbbbbbbbbbbbbbbbbbbb7';

    public function test_a_headless_turn_works_in_its_container_and_a_run_on_the_users_machine_does_not(): void
    {
        $actor = $this->actor();

        $turn = $this->runOn($actor->actorId(), DriverRunType::Turn);
        $onMachine = $this->runOn($actor->actorId(), DriverRunType::Terminal);

        $this->assertSame([true, StreamJsonDriver::class], [$turn->worksInAgentContainer(), $turn->processDriver()]);
        $this->assertSame(
            [false, TerminalDriver::class],
            [$onMachine->worksInAgentContainer(), $onMachine->processDriver()],
        );
    }

    /**
     * A new run of the actor on a driver that runs in a container.
     */
    private function runOn(string $actorId, DriverRunType $type): DriverRun
    {
        $tokenHash = DriverRun::hashOf(Str::random());
        $command = new CreateDriverRunCommand($actorId, self::INBOX_ID, $tokenHash, StreamJsonDriver::class, $type);

        return DriverRun::query()->whereKey($this->dispatch($command)->id)->firstOrFail();
    }
}
