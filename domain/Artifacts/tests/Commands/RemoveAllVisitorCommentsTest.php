<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\RemoveAllVisitorComments\RemoveAllVisitorCommentsCommand;
use Domain\Artifacts\Events\ArtifactVisitorCommentsChanged;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Domain\Artifacts\Tests\Support\SeedsVisitorComments;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(RemoveAllVisitorCommentsCommand::class)]
final class RemoveAllVisitorCommentsTest extends EngineTestCase
{
    use SeedsVisitorComments;

    private string $artifactId;

    private ArtifactVisitorComment $comment;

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

        $this->comment = $this->visitorComment($this->artifactId);
    }

    public function test_it_is_refused_to_who_neither_changes_the_artifact_nor_made_the_link(): void
    {
        $this->signIn($this->actor());

        $this->expectException(LinkRefused::class);

        $this->dispatch(new RemoveAllVisitorCommentsCommand($this->artifactId));
    }

    public function test_it_deletes_every_comment_on_the_artifact_at_once(): void
    {
        $this->assertTrue($this->sendAsVisitor($this->artifactId));

        $command = new RemoveAllVisitorCommentsCommand($this->artifactId);

        $this->journal->dispatched([$command, $command], function (AssertableJournal $journal): void {
            $journal->assertRaised(ArtifactVisitorCommentsChanged::class, times: 1);
        });

        $this->assertSame(0, ArtifactVisitorComment::query()->forArtifact($this->artifactId)->count());
    }
}
