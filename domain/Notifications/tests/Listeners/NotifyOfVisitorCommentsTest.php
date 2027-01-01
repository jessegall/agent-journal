<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Events\ArtifactVisitorsCommented;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notifications\Listeners\NotifyOfVisitorComments;
use Domain\Notifications\Models\Notification;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ArtifactsDomain::class)]
#[TestSubject(NotifyOfVisitorComments::class)]
final class NotifyOfVisitorCommentsTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_user_who_shares_is_notified_once_for_many_comments(): void
    {
        $owner = $this->actor();
        $commented = new ArtifactVisitorsCommented('01arz3ndektsv4rrffq69g5fav', $owner->actorId());

        $this->journal->dispatched([$commented, $commented], function (): void {});

        $this->assertSame([$owner->actorId()], Notification::query()->textsOf('recipient'));
    }
}
