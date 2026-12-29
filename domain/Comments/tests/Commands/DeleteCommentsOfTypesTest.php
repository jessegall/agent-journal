<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use Domain\Comments\Commands\DeleteCommentsOfTypes\DeleteCommentsOfTypesCommand;
use Domain\Comments\Models\Comment;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteCommentsOfTypesCommand::class)]
final class DeleteCommentsOfTypesTest extends EngineTestCase
{
    use CommentsOnBookmark;

    public function test_only_the_comments_on_records_of_those_types_go(): void
    {
        $comment = $this->comment();

        $this->dispatch(new DeleteCommentsOfTypesCommand(['book', 'book_mark']));

        $this->assertSame([$comment->id], Comment::query()->textsOf('id'));

        $this->dispatch(new DeleteCommentsOfTypesCommand(['bookmark']));

        $this->assertSame([], Comment::query()->textsOf('id'));
    }
}
