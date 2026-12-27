<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\Exceptions\DriverKeyTaken;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountProviderRegistry::class)]
final class AccountProviderRegistryTest extends EngineTestCase
{
    public function test_a_provider_brings_its_drivers_and_its_hooks(): void
    {
        $providers = $this->app->make(AccountProviderRegistry::class);
        $drivers = $this->app->make(DriverRegistry::class);

        foreach ($providers->all() as $provider) {
            $this->assertContains($provider->agentDriver(), $provider->drivers());
            $this->assertContains($provider->terminalDriver(), $provider->drivers());
            $this->assertContains($provider->relayDriver(), $provider->drivers());
            $this->assertInstanceOf($provider->hookProtocol(), $providers->hooksFor($provider->key())->get());

            foreach ($provider->drivers() as $driver) {
                $this->assertSame($driver, $drivers->classOf($driver::key()));
            }
        }

        $this->assertTrue($providers->hooksFor('unknown')->isEmpty());
    }

    public function test_only_a_sign_in_without_a_code_to_copy_opens_its_page_by_itself(): void
    {
        $this->assertTrue(new Claude\ClaudeAccountProvider()->signIn()->opensPage());
        $this->assertFalse(new Codex\CodexAccountProvider()->signIn()->opensPage());
    }

    public function test_each_provider_finds_its_own_models_and_efforts_by_their_keys(): void
    {
        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            foreach ($provider->models()->all() as $model) {
                $this->assertSame($model, $provider->models()->modelOf($model->key()));
            }

            foreach ($provider->models()->efforts() as $effort) {
                $this->assertSame($effort, $provider->models()->effortOf($effort->key()));
            }
        }
    }

    public function test_the_private_files_hold_those_of_every_provider(): void
    {
        $registry = $this->app->make(AccountProviderRegistry::class);

        foreach ($registry->all() as $provider) {
            foreach ($provider->files()->instructionFiles()->privateFiles as $name) {
                $this->assertContains($name, $registry->privateFiles());
            }
        }
    }

    public function test_two_providers_of_one_key_are_refused(): void
    {
        $providers = [
            Claude\ClaudeAccountProvider::class,
            Codex\CodexAccountProvider::class,
            Claude\ClaudeAccountProvider::class,
        ];

        $this->assertThrows(fn () => new AccountProviderRegistry($providers, $this->app), DriverKeyTaken::class);
    }

    public function test_two_drivers_of_one_key_are_refused(): void
    {
        $drivers = [Claude\PrintDriver::class, Claude\PrintDriver::class];

        $this->assertThrows(fn () => new DriverRegistry($drivers), DriverKeyTaken::class);
    }
}
