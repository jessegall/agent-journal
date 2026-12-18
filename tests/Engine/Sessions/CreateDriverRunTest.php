<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(CreateDriverRunCommand::class)]
final class CreateDriverRunTest extends EngineTestCase
{
    public function test_a_run_opens_for_the_actor_under_the_hash_of_its_token(): void
    {
        $actorId = $this->actor()->getKey();

        $this->recordEvents();

        $command = new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('token'), StreamJsonDriver::class, DriverRunType::Terminal, workingFolder: new Some('/work'));
        $created = $this->dispatch($command);

        $run = DriverRun::query()->findOrFail($created->id);

        $this->assertSame([
            $actorId,
            'inbox:chat',
            DriverRun::hashOf('token'),
        ], [
            $run->actor_id,
            $run->subject,
            $run->token_hash,
        ]);

        $this->assertSame(StreamJsonDriver::class, $run->driver);
        $this->assertSame(DriverRunType::Terminal, $run->type);
        $this->assertSame('/work', $run->working_folder->get());
        $this->assertFalse($run->is_ended);
        $this->assertRaised(DriverRunStarted::class);
    }
}
