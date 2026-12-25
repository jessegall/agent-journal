<?php

declare(strict_types=1);

namespace Tests\Engine\Settings;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Engine\Settings\Settings;
use Domain\Core\Agents\AgentsDomain;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(SettingDeclarationRegistry::class)]
final class SettingDeclarationRegistryTest extends EngineTestCase
{
    /**
     * @param  string  $key  as people's journals hold it since the Agents domain declared it
     */
    #[TestWith(['presence.offline_after_minutes'])]
    #[TestWith(['drivers.open_minutes'])]
    public function test_the_engine_declares_what_it_reads_itself_under_the_key_it_was_saved_by(string $key): void
    {
        $this->actor();

        $settings = $this->app->make(Settings::class);

        $this->assertSame(15, $settings->numberOf($key));

        $this->dispatch(new UpdateSettingCommand($key, 40));

        $this->assertSame(40, $settings->numberOf($key));
        $this->assertNotContains($key, array_column($this->app->make(AgentsDomain::class)->settings(), 'key'));
    }
}
