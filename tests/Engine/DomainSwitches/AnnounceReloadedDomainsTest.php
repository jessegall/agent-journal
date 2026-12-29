<?php

declare(strict_types=1);

namespace Tests\Engine\DomainSwitches;

use App\Engine\DomainSwitches\Commands\AnnounceReloadedDomains\AnnounceReloadedDomainsCommand;
use App\Engine\DomainSwitches\Events\DomainsReloaded;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AnnounceReloadedDomainsCommand::class)]
final class AnnounceReloadedDomainsTest extends EngineTestCase
{
    public function test_the_console_command_of_the_reload_raises_that_the_domains_are_reloaded(): void
    {
        $this->recordEvents();

        $this->artisan('journal:announce-domains')->assertSuccessful();

        $this->assertRaised(DomainsReloaded::class);
    }
}
