<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Domain\Notifications\Listeners\NotifyOfSharedArtifact;
use Domain\Notifications\Models\Notification;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotifyOfSharedArtifact::class)]
#[RequiresOptionalDomain(ArtifactsDomain::class)]
final class NotifyOfSharedArtifactTest extends EngineTestCase
{
    use SharesByLink;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');
    }

    public function test_the_user_of_an_artifact_is_told_when_somebody_else_shares_it(): void
    {
        $owner = $this->actor();
        [, $artifactId] = $this->publishedScreen();

        $this->signIn($owner);
        $this->sharedLink($artifactId, 'own secret');

        $this->assertSame(0, Notification::query()->count());

        $this->signIn($this->newActor());
        $this->sharedLink($artifactId, 'their secret');

        $this->assertSame([$owner->actorId()], Notification::query()->textsOf('recipient'));
    }
}
