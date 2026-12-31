<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Commands\ReportBrokenScreens\ReportBrokenScreensCommand;
use Domain\Artifacts\Data\BrokenScreensData;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notifications\Listeners\NotifyOfBrokenScreens;
use Domain\Notifications\Models\Notification;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ArtifactsDomain::class)]
#[TestSubject(NotifyOfBrokenScreens::class)]
final class NotifyOfBrokenScreensTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_the_user_is_notified_of_screens_an_agent_left_broken(): void
    {
        $owner = $this->actor();
        $agent = $this->agentActor();
        $artifact = $this->artifactOf($agent);

        $this->dispatch(new ReportBrokenScreensCommand($artifact->id, new BrokenScreensData($agent->actorId(), ['loop'])));

        $this->assertSame([$owner->actorId()], Notification::query()->textsOf('recipient'));
    }
}
