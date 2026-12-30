<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Comments\CommentsDomain;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Http\Pages\ChatDocumentPage;
use Domain\Documents\Models\Document;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatDocumentPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(CommentsDomain::class)]
final class CommentsOnChatDocumentTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_words_of_a_document_are_commented_on_and_the_talk_comes_back_after_undo(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $uri = route('chats.documents.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ]);

        $sendHref = $this->get($uri)->inertiaProps('recordComments.textPart.comments.sendHref');

        $this->from($uri)->post($sendHref, [
            'text' => 'Which one?',
            'quote' => 'Text',
            'quoteBefore' => 'It is a',
            'quoteAfter' => '.',
            'quoteStart' => 8,
        ])->assertRedirect($uri);

        $comment = $this->get($uri)->inertiaProps('recordComments.textPart.comments.comments.0');

        $this->assertSame(['Text', 'It is a', 8], [$comment['quote'], $comment['quoteBefore'], $comment['quoteStart']]);

        $this->from($uri)->post($comment['resolveHref']);
        $this->get($uri)->assertInertia(fn (AssertableInertia $page) => $page->where('recordComments.textPart.count', 0));

        $this->from($uri)->post($comment['reopenHref']);
        $this->get($uri)->assertInertia(fn (AssertableInertia $page) => $page->where('recordComments.textPart.count', 1));
    }

    /**
     * A chat of the signed-in user with a document docked in it; gives the chat's id and the id of its record.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $document = $this->dispatch(
            new CreateDocumentCommand(CreateDocumentData::new(title: 'Notes', abstract: 'Short.', body: 'Text.')),
        );

        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Document::class, $document->id));

        return [$chatId, $document->id];
    }
}
