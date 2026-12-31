<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Artifacts\Commands\ForgetLinkSecret\ForgetLinkSecretCommand;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForgetLinkSecretCommand::class)]
final class ForgetLinkSecretTest extends EngineTestCase
{
    use SharesByLink;

    public function test_it_leaves_a_link_that_has_another_secret_by_now(): void
    {
        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $this->fakeSecrets();
        [, $artifactId] = $this->publishedScreen();

        $this->signIn($this->actor());
        $this->lease();

        $approval = $this->approval($this->readyRelease($artifactId), secretKept: new Some('first secret'));

        $this->dispatch(new IssueArtifactLinkCommand($artifactId, $approval));

        $kept = $this->linkOf($artifactId)->secret_reference->get();

        $this->dispatch(new ForgetLinkSecretCommand($artifactId, 'an earlier one'));

        $this->assertSame($kept, $this->linkOf($artifactId)->secret_reference->get());

        $this->dispatch(new ForgetLinkSecretCommand($artifactId, $kept));

        $this->assertTrue($this->linkOf($artifactId)->secret_reference->isEmpty());
    }
}
