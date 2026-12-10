<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Unit\Events;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Comments\Events\CommentPosted;
use Domain\Comments\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\AssertsListSubjects;

/**
 * A posted comment refreshes the comments list and no other.
 */
final class CommentsListSubjectsTest extends TestCase
{
    use AssertsListSubjects;

    public function test_a_posted_comment_refreshes_the_comments_list(): void
    {
        $fact = new CommentPosted('comment', new RecordIdentity('task', '01JD8X0G9M3QZ6V4K2RUN0000A'));

        $this->assertChangesOnlyLists($fact, PageData::Comments);
    }
}
