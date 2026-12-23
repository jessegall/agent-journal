<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude;
use App\Drivers\Claude\RelayDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\NativeDriver;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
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

    public function test_the_journal_starts_only_a_driver_that_can_be_started_on_an_account_of_its_provider(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json.jsonl');

        $this->app->instance(DriverLauncher::class, RecordedDriver::fromFile($recording));

        $registry = $this->app->make(DriverRegistry::class);
        $account = Account::query()->findOrFail($this->accountId());

        $this->assertInstanceOf(StreamJsonDriver::class, $registry->launchableFor(StreamJsonDriver::class, $account));
        $this->assertThrows(fn () => $registry->launchableFor(RelayDriver::class, $account), DriverStartRefused::class);
        $this->assertThrows(fn () => $registry->launchableFor(AppServerDriver::class, $account), AccountRefused::class);
    }

    public function test_a_subagent_on_the_users_machine_goes_on_in_the_sessions_of_its_driver_in_a_container(): void
    {
        $this->assertSame(StreamJsonDriver::sessionKey(), RelayDriver::sessionKey());
        $this->assertSame(AppServerDriver::sessionKey(), Codex\RelayDriver::sessionKey());
        $this->assertNotSame(StreamJsonDriver::sessionKey(), AppServerDriver::sessionKey());
    }

    public function test_an_unknown_key_is_refused(): void
    {
        $this->assertThrows(fn () => $this->app->make(DriverRegistry::class)->classOf('nobody.nothing'), DriverUnknown::class);
    }

    public function test_the_journal_never_starts_a_native_subagent_itself(): void
    {
        $registry = $this->app->make(DriverRegistry::class);
        $account = Account::query()->findOrFail($this->accountId());

        $this->assertInstanceOf(NativeDriver::class, $registry->driverFor(Claude\NativeDriver::class));
        $this->assertNotContains('claude.native', [...$registry->containerKeys(), ...$registry->machineKeys()]);
        $this->assertThrows(
            fn () => $registry->launchableFor(Claude\NativeDriver::class, $account),
            DriverStartRefused::class,
        );
    }

    public function test_each_provider_has_the_driver_that_answers_one_prompt_on_it(): void
    {
        $registry = $this->app->make(DriverRegistry::class);

        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            foreach ($registry->disposableFor($provider) as $driver) {
                $this->assertSame($provider::class, $driver::provider());
            }
        }

        $this->assertInstanceOf(
            Claude\DisposableDriver::class,
            $registry->disposableFor(new Claude\ClaudeAccountProvider())->get(),
        );
    }
}
