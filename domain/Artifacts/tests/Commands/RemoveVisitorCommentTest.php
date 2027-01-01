<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\RemoveVisitorComment\RemoveVisitorCommentCommand;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Domain\Artifacts\Tests\Support\SeedsVisitorComments;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveVisitorCommentCommand::class)]
final class RemoveVisitorCommentTest extends EngineTestCase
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

    public function test_it_deletes_the_comment_and_stays_deleted(): void
    {
        $this->dispatch(new RemoveVisitorCommentCommand($this->artifactId, $this->comment->id));
        $this->dispatch(new RemoveVisitorCommentCommand($this->artifactId, $this->comment->id));

        $this->assertModelMissing($this->comment);
    }
}
