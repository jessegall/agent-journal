<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use App\Engine\Options\Some;
use Domain\Artifacts\Commands\EndArtifactLink\EndArtifactLinkCommand;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Jobs\EraseLinkSecret;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EraseLinkSecret::class)]
final class EraseLinkSecretTest extends EngineTestCase
{
    use SharesByLink;

    public function test_the_link_forgets_its_secret_only_once_it_is_erased(): void
    {
        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $secrets = $this->fakeSecrets();
        [, $artifactId] = $this->publishedScreen();

        $this->signIn($this->actor());
        $this->lease();

        $approval = $this->approval($this->readyRelease($artifactId), secretKept: new Some('first secret'));

        $this->dispatch(new IssueArtifactLinkCommand($artifactId, $approval));
        Queue::fake([EraseLinkSecret::class]);
        $this->dispatch(new EndArtifactLinkCommand($artifactId, 1));

        $job = Queue::pushed(EraseLinkSecret::class)->sole();

        $this->assertTrue($this->linkOf($artifactId)->secret_reference->isDefined());

        $this->app->call([$job, 'handle']);

        $this->assertTrue($this->linkOf($artifactId)->secret_reference->isEmpty());
        $this->assertSame(0, $secrets->count());
    }
}
