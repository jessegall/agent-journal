<?php

declare(strict_types=1);

namespace Tests\Comments;

use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Listeners\DeleteCommentsOfDeletedRecord;
use Domain\Comments\Models\Comment;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteCommentsOfDeletedRecord::class)]
final class DeleteCommentsOfDeletedRecordTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_comments_of_a_deleted_document_go_with_it(): void
    {
        $this->actor();

        [$goneId, $keptId] = [$this->documentId(), $this->documentId()];

        $this->commentOn("document:{$goneId}");

        $keptCommentId = $this->commentOn("document:{$keptId}");

        $this->dispatch(new DeleteDocumentCommand($goneId));

        $this->assertSame([$keptCommentId], Comment::query()->textsOf('id'));
    }

    public function test_the_comments_of_a_deleted_chat_go_with_it(): void
    {
        $actor = $this->actor();
        $goneId = $this->openInbox('Talk', [$actor])->id;
        $keptId = $this->openInbox('Work', [$actor])->id;

        $this->commentOn("inbox:{$goneId}");

        $keptCommentId = $this->commentOn("inbox:{$keptId}");

        $this->dispatch(new DeleteInboxCommand($goneId));

        $this->assertSame([$keptCommentId], Comment::query()->textsOf('id'));
    }

    /**
     * A new document, by its id.
     */
    private function documentId(): string
    {
        $data = CreateDocumentData::new(title: 'Stock list', body: 'Counted.');

        return $this->dispatch(new CreateDocumentCommand($data))->id;
    }

    /**
     * A new comment on the record, by its id.
     */
    private function commentOn(string $record): string
    {
        return $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Count again.', $record)))->id;
    }
}
