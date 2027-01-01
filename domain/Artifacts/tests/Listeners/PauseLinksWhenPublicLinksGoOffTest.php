<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Listeners;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Sharing\PublicLinks;
use Domain\Artifacts\Listeners\PauseLinksWhenPublicLinksGoOff;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PauseLinksWhenPublicLinksGoOff::class)]
final class PauseLinksWhenPublicLinksGoOffTest extends EngineTestCase
{
    use SharesByLink;

    public function test_no_link_to_an_artifact_stays_leased_once_the_switch_goes_off(): void
    {
        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));
        $this->lease();
        $this->assertTrue(ArtifactLinkLease::runningAddress()->isDefined());

        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, false));

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isEmpty());
    }
}
