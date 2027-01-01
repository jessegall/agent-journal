<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\SwitchVisitorComments\SwitchVisitorCommentsCommand;
use Domain\Artifacts\Events\ArtifactVisitorCommentsChanged;
use Domain\Artifacts\Events\ArtifactVisitorCommentEvent;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(SwitchVisitorCommentsCommand::class)]
final class SwitchVisitorCommentsTest extends EngineTestCase
{
    use SharesByLink;

    private string $artifactId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($this->actor());
        $this->sharedLink($this->artifactId);
    }

    public function test_it_switches_the_comments_of_the_open_link(): void
    {
        $this->journal->dispatched([
            new SwitchVisitorCommentsCommand($this->artifactId, true),
        ], function (AssertableJournal $journal): void {
            $journal->assertRaised(
                ArtifactVisitorCommentsChanged::class,
                static fn (ArtifactVisitorCommentsChanged $event): bool => ! $event->isInGroup(
                    ArtifactVisitorCommentEvent::class,
                ),
                times: 1,
            );
        });

        $this->assertTrue($this->linkOf($this->artifactId)->comments_open);
    }

    public function test_an_agent_is_refused(): void
    {
        $this->current()->actAs($this->agentActor());

        $this->expectException(LinkRefused::class);

        $this->dispatch(new SwitchVisitorCommentsCommand($this->artifactId, true));
    }
}
