<?php

declare(strict_types=1);

namespace Tests\Engine\DomainSwitches;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Contracts\RunningWorkSource;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Events\DomainSwitchUpdated;
use App\Engine\DomainSwitches\Exceptions\DomainSwitchRefused;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Autofill\AutofillDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Memory\MemoryDomain;
use Domain\Toolkits\Images\RunningToolkitWork;
use Domain\Toolkits\ToolkitsDomain;
use Illuminate\Support\Facades\Bus;
use Override;

#[CommandTest(UpdateDomainSwitchCommand::class)]
final class UpdateDomainSwitchTest extends EngineTestCase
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
    }

    public function test_switching_a_domain_off_records_it_and_reloads_the_workers(): void
    {
        $this->recordEvents();

        $this->switch('memory', false);

        $this->assertSame([MemoryDomain::class], $this->switchedOff());
        $this->assertRaised(DomainSwitchUpdated::class);

        Bus::assertDispatched(ReloadServer::class);
    }

    public function test_switching_a_domain_on_again_takes_it_off_the_switched_off_ones(): void
    {
        $this->switch('memory', false);
        $this->switch('memory', true);

        $this->assertSame([], $this->switchedOff());
    }

    public function test_a_core_domain_is_never_switched_off(): void
    {
        $label = new AgentsDomain()->title();

        $this->expectExceptionObject(DomainSwitchRefused::coreDomain($label));

        $this->switch('agents', false);
    }

    public function test_a_key_no_domain_has_is_refused(): void
    {
        $this->expectExceptionObject(DomainSwitchRefused::unknown('nothing-here'));

        $this->switch('nothing-here', false);
    }

    public function test_switching_a_domain_on_switches_on_every_domain_it_requires(): void
    {
        $this->switch('notifications', false);
        $this->switch('chat', false);
        $this->switch('autofill', false);

        $this->switch('autofill', true);

        $this->assertSame([], $this->switchedOff());
    }

    public function test_switching_a_domain_off_leaves_the_domains_that_require_it_switched_on(): void
    {
        $this->switch('chat', false);

        $this->assertNotContains(AutofillDomain::class, $this->switchedOff());
    }

    /**
     * Switches the domain the key names on or off.
     */
    public function test_a_domain_that_runs_work_or_whose_dependant_does_is_not_switched_off_until_it_is_done(): void
    {
        $this->app->instance(RunningToolkitWork::class, new class implements RunningWorkSource
        {
            #[Override]
            public function runningWork(): array
            {
                return [
                    'Building the toolkit of Writer',
                ];
            }
        });

        $this->assertThrows(fn () => $this->switch('toolkits', false), DomainSwitchRefused::class);
        $this->assertThrows(fn () => $this->switch('profiles', false), DomainSwitchRefused::class);
        $this->assertSame([], $this->switchedOff());

        $this->app->forgetInstance(RunningToolkitWork::class);

        $this->switch('toolkits', false);

        $this->assertSame([ToolkitsDomain::class], $this->switchedOff());
    }

    /**
     * @param  string  $domain
     * @param  bool  $isOn
     * @return void
     */
    private function switch(string $domain, bool $isOn): void
    {
        $data = UpdateDomainSwitchData::from(['isOn' => $isOn]);

        $this->dispatch(new UpdateDomainSwitchCommand($domain, $data));
    }

    /**
     * The class of every domain switched off.
     *
     * @return list<string>
     */
    private function switchedOff(): array
    {
        return $this->app->make(SwitchedOffDomainReader::class)->classes();
    }
}
