<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\RunSightingLog;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunSightingLog::class)]
final class RunSightingLogTest extends EngineTestCase
{
    public function test_a_run_counts_as_seen_from_its_first_call_also_when_that_was_cut_off(): void
    {
        $caller = $this->runWith('a-token-of-the-caller');
        $silent = $this->runWith('a-token-of-the-silent-one');

        DriverRunHookCall::creating(static fn () => throw new RuntimeException('The database took too long.'));

        $this->withExceptionHandling()->withToken('a-token-of-the-caller')
            ->postJson('/hooks/claude', ['hook_event_name' => 'SessionStart'])
            ->assertSuccessful();

        $sightings = $this->app->make(RunSightingLog::class);

        $this->assertTrue($sightings->hasSeen($caller->id));
        $this->assertFalse($sightings->hasSeen($silent->id));
    }

    /**
     * A run whose driver calls with the token.
     */
    private function runWith(string $token): DriverRun
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            DriverRun::hashOf($token),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));

        return DriverRun::query()->findOrFail($run->id);
    }
}
