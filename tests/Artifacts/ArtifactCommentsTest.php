<?php

declare(strict_types=1);

namespace Tests\Artifacts;

use App\Engine\Records\Commands\EndRecordShare\EndRecordShareCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Comments\Http\CommentMoments;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\HiddenRecordReader;
use Domain\Comments\Tests\Support\SeedsComments;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(HiddenRecordReader::class)]
final class ArtifactCommentsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsArtifacts;
    use SeedsComments;

    public function test_comments_on_twenty_artifacts_are_listed_with_the_queries_of_one(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $owner = $this->makeOwner($this->newActor());
        $list = fn () => $this->asActor($owner, static fn () => Comment::query()->visibleTo($owner)->get());

        $this->commentOf($user, 'artifact:'.$this->artifactOf($agent)->id);

        $one = $this->queriesOn('artifacts', $list);

        foreach (range(1, 19) as $number) {
            $this->commentOf($user, 'artifact:'.$this->artifactOf($agent, "Screens {$number}")->id);
        }

        $all = $this->queriesOn('artifacts', $list);

        $this->assertSame(count($one), count($all));
    }

    public function test_a_comment_on_an_artifact_is_read_only_by_who_may_see_the_artifact_now(): void
    {
        $first = $this->actor();
        $agent = $this->agentActor();
        $second = $this->newActor();
        $owner = $this->makeOwner($this->newActor());
        $record = 'artifact:'.$this->artifactOf($agent)->id;
        $comment = $this->commentOf($first, $record);

        $this->assertSame([$agent->actorId()], $this->toldOf($comment));

        $document = $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: 'Stock', body: 'Counted.')));
        $onDocument = $this->commentOf($first, "document:{$document->id}");

        $this->assertSame([$onDocument->id], Comment::query()->visibleTo($owner)->textsOf('id'));
        $this->assertFalse(Comment::query()->findOrFail($comment->id)->isVisibleTo($owner));
        $this->assertSame([], $this->asActor(
            $owner,
            fn (): array => $this->app->make(CommentMoments::class)->momentsOf([$comment->id]),
        ));
        $this->assertNotSame([], $this->app->make(CommentMoments::class)->momentsOf([$comment->id]));

        $audience = Audience::ofActor($second->actorId());

        $this->asActor($agent, fn () => $this->dispatch(new ShareRecordCommand($record, $audience)));

        $own = $this->commentOf($second, $record, 'Mine.');

        $this->assertTrue(Comment::query()->findOrFail($own->id)->isVisibleTo($second));
        $this->assertContains($comment->id, Comment::query()->visibleTo($second)->textsOf('id'));

        $this->asActor($agent, fn () => $this->dispatch(new EndRecordShareCommand($record, $audience)));

        $seen = Comment::query()->visibleTo($second)->textsOf('id');

        $this->assertNotContains($own->id, $seen);
        $this->assertNotContains($comment->id, $seen);
        $this->assertFalse(Comment::query()->findOrFail($own->id)->isVisibleTo($second));
    }
}
