<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\Exceptions\ProgramKeyTaken;
use App\Engine\Drivers\ProviderHooksRegistry;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(AccountProviderRegistry::class)]
final class AccountProviderRegistryTest extends EngineTestCase
{
    public function test_a_provider_brings_its_drivers_and_its_hooks(): void
    {
        $providers = $this->app->make(AccountProviderRegistry::class);
        $drivers = $this->app->make(DriverRegistry::class);
        $hooks = $this->app->make(ProviderHooksRegistry::class);

        foreach ($providers->all() as $provider) {
            $this->assertContains($provider->agentDriver(), $provider->drivers());
            $this->assertContains($provider->terminalDriver(), $provider->drivers());
            $this->assertInstanceOf($provider->hookProtocol(), $hooks->hooksFor($provider->key())->get());

            foreach ($provider->drivers() as $driver) {
                $this->assertSame($driver, $drivers->classOf($driver::key()));
            }
        }

        $this->assertTrue($hooks->hooksFor('unknown')->isEmpty());
    }

    public function test_claudes_setup_token_sign_in_gives_its_steps_and_the_command_to_copy(): void
    {
        $signIns = new Claude\ClaudeAccountProvider()->signIns();
        $setupToken = array_find($signIns, static fn ($signIn): bool => ! $signIn->isLogin);

        $this->assertCount(4, $setupToken->steps);
        $this->assertSame('claude setup-token', $setupToken->command->get());
    }

    public function test_two_providers_of_one_key_are_refused(): void
    {
        $providers = [
            Claude\ClaudeAccountProvider::class,
            Codex\CodexAccountProvider::class,
            Claude\ClaudeAccountProvider::class,
        ];

        $this->assertThrows(static fn () => new AccountProviderRegistry($providers), ProgramKeyTaken::class);
    }

    public function test_two_drivers_of_one_key_are_refused(): void
    {
        $drivers = [
            Claude\PrintDriver::class,
            Claude\PrintDriver::class,
        ];

        $this->assertThrows(fn () => new DriverRegistry($this->app, $drivers), ProgramKeyTaken::class);
    }
}
