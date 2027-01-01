<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\MarkVisitorCommentsNoticed\MarkVisitorCommentsNoticedCommand;
use Domain\Artifacts\Events\ArtifactVisitorCommentsChanged;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Domain\Artifacts\Tests\Support\SeedsVisitorComments;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(MarkVisitorCommentsNoticedCommand::class)]
final class MarkVisitorCommentsNoticedTest extends EngineTestCase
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

    public function test_it_marks_the_comments_nobody_was_told_of(): void
    {
        $this->assertTrue($this->sendAsVisitor($this->artifactId));

        $command = new MarkVisitorCommentsNoticedCommand($this->artifactId);

        $this->journal->dispatched([$command], function (AssertableJournal $journal): void {
            $journal->assertRaised(ArtifactVisitorCommentsChanged::class, times: 1);
        });

        $this->assertSame(0, ArtifactVisitorComment::query()->forArtifact($this->artifactId)->unnoticed()->count());
        $this->assertNotNull($this->comment->refresh()->noticed_at);
    }
}
