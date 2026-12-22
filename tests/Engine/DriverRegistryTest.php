<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\Exceptions\DriverUnknown;
use Illuminate\Container\Container;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[EngineTest(DriverRegistry::class)]
final class DriverRegistryTest extends EngineTestCase
{
    public function test_a_listed_key_gives_its_driver(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json.jsonl');

        $this->app->instance(DriverLauncher::class, RecordedDriver::fromFile($recording));

        $this->assertInstanceOf(
            StreamJsonDriver::class,
            $this->app->make(DriverRegistry::class)->driverFor(StreamJsonDriver::class),
        );
    }

    public function test_a_driver_comes_from_the_container_of_the_request_that_asks(): void
    {
        $registry = $this->app->make(DriverRegistry::class);
        $request = new Container();
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json.jsonl');

        $this->app->instance(DriverLauncher::class, RecordedDriver::fromFile($recording));

        $driver = $this->app->make(StreamJsonDriver::class);

        $request->instance(StreamJsonDriver::class, $driver);
        Container::setInstance($request);

        try {
            $made = $registry->driverFor(StreamJsonDriver::class);
        } finally {
            Container::setInstance($this->app);
        }

        $this->assertSame($driver, $made);
    }

    public function test_an_unknown_key_is_refused(): void
    {
        $this->assertThrows(fn () => $this->app->make(DriverRegistry::class)->classOf('nobody.nothing'), DriverUnknown::class);
    }
}
