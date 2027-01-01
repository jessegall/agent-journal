<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Sharing\Listeners\CloseSharedPagesWhenLinksGoOff;
use App\Engine\Sharing\Models\SharedLinkLease;
use App\Engine\Sharing\PublicLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(CloseSharedPagesWhenLinksGoOff::class)]
final class CloseSharedPagesWhenLinksGoOffTest extends EngineTestCase
{
    use SeedsSharedLinks;

    public function test_the_lease_closes_with_the_switch_and_again_with_its_reset(): void
    {
        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));
        $this->leaseShared();
        $this->assertSame(1, SharedLinkLease::query()->running()->count());

        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, false));
        $this->assertSame(0, SharedLinkLease::query()->running()->count());

        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));
        $this->leaseShared();
        $this->dispatch(new ResetSettingCommand(PublicLinks::ON_SETTING));
        $this->assertSame(0, SharedLinkLease::query()->running()->count());
    }
}
