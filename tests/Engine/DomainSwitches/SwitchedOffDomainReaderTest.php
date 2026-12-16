<?php

declare(strict_types=1);

namespace Tests\Engine\DomainSwitches;

use App\Engine\Bus\CommandBus;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\MemoryDomain;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Schema;
use Override;

#[EngineTest(SwitchedOffDomainReader::class)]
final class SwitchedOffDomainReaderTest extends EngineTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->actor();

        $this->dispatch(new UpdateDomainSwitchCommand('memory', UpdateDomainSwitchData::from(['isOn' => false])));
    }

    public function test_a_domain_switched_off_is_read_as_off(): void
    {
        $this->assertSame([MemoryDomain::class], $this->reader(false)->classes());
    }

    public function test_without_a_database_every_domain_is_on(): void
    {
        $this->assertSame([], $this->reader(true)->classes());
    }

    public function test_before_the_first_migration_made_the_switches_every_domain_is_on(): void
    {
        Schema::drop('domain_switches');

        $this->assertSame([], $this->reader(false)->classes());
    }

    /**
     * The reader, told whether the code runs without a database.
     */
    private function reader(bool $withoutDatabase): SwitchedOffDomainReader
    {
        return new SwitchedOffDomainReader($withoutDatabase);
    }
}
