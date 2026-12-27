<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\ReuseRunToken\ReuseRunTokenCommand;
use App\Engine\Sessions\Models\DriverRun;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReuseRunTokenCommand::class)]
final class ReuseRunTokenTest extends EngineTestCase
{
    public function test_an_open_run_is_found_by_the_token_its_driver_kept_as_well(): void
    {
        $run = $this->openRun();

        $this->dispatch(new ReuseRunTokenCommand($run->id, DriverRun::hashOf('kept-token')));

        $this->assertSame($run->id, DriverRun::query()->issuedToken('kept-token')->sole()->id);
    }

    public function test_a_run_that_ended_takes_no_token(): void
    {
        $run = $this->openRun();

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertThrows(
            fn () => $this->dispatch(new ReuseRunTokenCommand($run->id, DriverRun::hashOf('kept-token'))),
            DomainRefusal::class,
        );
    }

    private function openRun(): DriverRun
    {
        $command = new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'a-subject',
            DriverRun::hashOf('own-token'),
            StreamJsonDriver::class,
        );

        return DriverRun::query()->findOrFail($this->dispatch($command)->id);
    }
}
