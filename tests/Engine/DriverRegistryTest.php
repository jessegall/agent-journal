<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\Exceptions\DriverUnknown;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;

#[EngineTest(DriverRegistry::class)]
final class DriverRegistryTest extends EngineTestCase
{
    public function test_a_listed_key_gives_its_driver(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json.jsonl');

        $this->app->instance(ProgramLauncher::class, RecordedProgram::fromFile($recording));

        $this->assertInstanceOf(StreamJsonDriver::class, $this->app->make(DriverRegistry::class)->driverFor(StreamJsonDriver::class));
    }

    public function test_an_unknown_key_is_refused(): void
    {
        $this->assertThrows(fn () => $this->app->make(DriverRegistry::class)->classOf('nobody.nothing'), DriverUnknown::class);
    }
}
