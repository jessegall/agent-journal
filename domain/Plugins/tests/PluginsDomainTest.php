<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use Domain\Plugins\PluginsDomain;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PluginsDomain::class)]
final class PluginsDomainTest extends EngineTestCase
{
    public function test_the_journal_runs_its_other_domains_with_plugins_switched_off(): void
    {
        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->actor();

        $this->dispatch(new UpdateDomainSwitchCommand('plugins', UpdateDomainSwitchData::new(false)));

        $this->app->forgetInstance(DomainRegistry::class);

        $domains = $this->app->make(DomainRegistry::class)->domains();
        $running = array_map(static fn (Domain $domain): string => $domain::class, $domains);

        $this->assertNotContains(PluginsDomain::class, $running);
        $this->assertNotSame([], $running);
    }
}
