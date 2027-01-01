<?php

declare(strict_types=1);

namespace Tests\Engine\DomainSwitches;

use App\Engine\Bus\CommandBus;
use App\Engine\DomainSwitches\Commands\UpdateExtensionSwitch\UpdateExtensionSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Extensions\Models\Extension;
use Domain\Memory\MemoryDomain;
use Domain\Notes\NotesDomain;
use Illuminate\Support\Facades\Bus;
use Domain\Documents\DocumentsDomain;
use Illuminate\Support\Str;
use Override;
use Tests\Support\SeedsSharedLinks;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateExtensionSwitchCommand::class)]
final class UpdateExtensionSwitchTest extends EngineTestCase
{
    use SeedsSharedLinks;

    use SeedsExtensions;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->actingOwner();
    }

    public function test_every_domain_of_the_extension_goes_off_and_on_together_with_one_reload_each_time(): void
    {
        $this->installsList(['box-labels' => $this->keptVersion('box-labels')], domains: [
            'box-labels' => [MemoryDomain::class, NotesDomain::class, DocumentsDomain::class],
        ]);
        $seeded = $this->seededLink((string) Str::ulid());

        $extensionId = Extension::query()->sole()->id;

        $this->dispatch(new UpdateExtensionSwitchCommand($extensionId, UpdateDomainSwitchData::new(false)));

        $this->assertEqualsCanonicalizing(
            [MemoryDomain::class, NotesDomain::class, DocumentsDomain::class],
            $this->app->make(SwitchedOffDomainReader::class)->classes(),
        );
        Bus::assertDispatchedTimes(ReloadServer::class, 1);

        $this->dispatch(new UpdateExtensionSwitchCommand($extensionId, UpdateDomainSwitchData::new(true)));

        $this->assertSame([], $this->app->make(SwitchedOffDomainReader::class)->classes());
        Bus::assertDispatchedTimes(ReloadServer::class, 2);
        $this->assertLinkEnded($seeded['link'], 'switched_off');
    }
}
