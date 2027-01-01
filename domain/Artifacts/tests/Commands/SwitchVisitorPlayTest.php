<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Commands\SwitchVisitorPlay\SwitchVisitorPlayCommand;
use Domain\Artifacts\Events\ArtifactVisitorPlayChanged;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(SwitchVisitorPlayCommand::class)]
final class SwitchVisitorPlayTest extends EngineTestCase
{
    use SharesByLink;

    private string $artifactId;

    private ArtifactRelease $release;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $this->signIn($this->actor());
        $this->lease();

        $this->artifactId = $this->playableArtifact();
        $this->release = $this->readyRelease($this->artifactId);

        $this->dispatch(new IssueArtifactLinkCommand($this->artifactId, $this->approval($this->release)));
    }

    public function test_a_link_stays_still_until_it_is_switched_on_after_a_preview(): void
    {
        $this->assertFalse($this->linkOf($this->artifactId)->plays);

        $this->assertThrows(
            fn () => $this->dispatch(new SwitchVisitorPlayCommand($this->artifactId, true, 1)),
            LinkRefused::class,
        );

        $this->previewed($this->release);

        $this->journal->dispatched([
            new SwitchVisitorPlayCommand($this->artifactId, true, 1),
        ], function (AssertableJournal $journal): void {
            $journal->assertRaised(ArtifactVisitorPlayChanged::class, times: 1);
        });

        $this->assertTrue($this->linkOf($this->artifactId)->plays);

        $this->dispatch(new SwitchVisitorPlayCommand($this->artifactId, false, 1));

        $this->assertFalse($this->linkOf($this->artifactId)->plays);
    }

    public function test_it_is_switched_on_only_by_who_previewed_the_copy_and_for_the_link_the_dialog_showed(): void
    {
        $this->previewed($this->release);

        $this->assertThrows(
            fn () => $this->dispatch(new SwitchVisitorPlayCommand($this->artifactId, true, 2)),
            LinkRefused::class,
        );

        $this->signIn($this->newActor());

        $this->assertThrows(
            fn () => $this->dispatch(new SwitchVisitorPlayCommand($this->artifactId, true, 1)),
            LinkRefused::class,
        );
        $this->assertFalse($this->linkOf($this->artifactId)->plays);
    }

    public function test_an_agent_is_refused(): void
    {
        $this->previewed($this->release);
        $this->current()->actAs($this->agentActor());

        $this->expectException(LinkRefused::class);

        $this->dispatch(new SwitchVisitorPlayCommand($this->artifactId, true, 1));
    }
}
