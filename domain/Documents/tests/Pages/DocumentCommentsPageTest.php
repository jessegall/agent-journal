<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Options\Some;
use App\Http\Screens\Attributes\ChildScreen;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Http\Pages\DocumentCommentsPage;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DocumentCommentsPage::class)]
final class DocumentCommentsPageTest extends EngineTestCase
{
    use SeedsDocuments;

    public function test_the_page_of_a_document_has_the_comments_between_its_other_panels(): void
    {
        $this->actor();

        $this->get(route('documents.show', $this->document()->id))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('panels.1.key', ChildScreen::of(DocumentCommentsPage::class)->key)
                ->where('quotePanel.key', ChildScreen::of(DocumentCommentsPage::class)->key),
        );
    }

    public function test_a_comment_quotes_the_text_is_answered_below_it_and_goes_once_resolved(): void
    {
        $this->actor();

        $href = route('documents.comments', $this->document()->id);
        $panel = $this->get($href)->inertiaProps('comments');

        $this->from($href)->post($panel['sendHref'], [
            'text' => 'Which one?',
            'quote' => 'First',
        ])->assertRedirect($href);

        $this->from($href)->post($panel['sendHref'], ['text' => 'Looks good.']);

        $first = $this->get($href)->inertiaProps('comments.comments.0');

        $this->from($href)->post($first['replyHref'], ['text' => 'This one.']);

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->has('comments.comments', 3)
            ->where('comments.comments.0.quote', 'First')
            ->where('comments.comments.1.text', 'This one.')
            ->where('comments.comments.1.replyHref', null)
            ->where('comments.comments.2.quote', null));

        $this->from($href)->post($first['resolveHref']);

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->has('comments.comments', 1)
            ->where('comments.comments.0.text', 'Looks good.'));
    }

    public function test_a_draft_is_not_talked_about(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->get(route('documents.show', $draft->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('panels', 2)
            ->where('quotePanel', null));
    }

    public function test_a_comment_shows_the_words_it_is_about_its_answers_and_the_title_of_its_document(): void
    {
        $this->actor();

        $document = $this->dispatch(new CreateDocumentCommand(
            CreateDocumentData::new(title: 'How to install', body: 'Copy the files first.'),
        ));

        $data = CreateCommentData::new('Which files?', "document:{$document->id}")->withQuote('the files');
        $comment = $this->dispatch(new CreateCommentCommand($data));
        $answer = $this->dispatch(new CreateCommentCommand($data, new Some($comment->id)));
        $address = route('documents.show', $document->id)."#words-{$comment->id}";

        foreach ([$comment, $answer] as $shown) {
            $this->get("/comments/{$shown->id}")->assertInertia(fn (AssertableInertia $page) => $page
                ->where('recordComments.fields.0.value', 'How to install')
                ->where('recordComments.fields.0.href', $address)
                ->where('recordComments.sectionPart.recordHref', $address)
                ->where('recordComments.sectionPart.comments.comments.0.quote', 'the files')
                ->where('recordComments.sectionPart.comments.comments.1.key', $answer->id));
        }
    }

    public function test_words_that_stand_in_the_document_twice_are_refused_until_enough_of_them_are_quoted(): void
    {
        $this->actor();

        $body = "Copy the **database** first.\n\nThen copy the photos.";

        $document = $this->dispatch(
            new CreateDocumentCommand(CreateDocumentData::new(title: 'Moving', abstract: 'Short.', body: $body)),
        );

        $values = [
            'text' => 'Which one?',
            'record' => "document:{$document->id}",
        ];

        JournalServer::tool(CreateCommentTool::class, [
            ...$values,
            'quote' => 'opy the',
        ])->assertHasErrors([__('comments.refused.quoted_more_than_once', ['count' => 2])]);

        JournalServer::tool(CreateCommentTool::class, [
            ...$values,
            'quote' => 'Drop the tables',
        ])->assertHasErrors([__('comments.refused.quote_not_found')]);

        JournalServer::tool(CreateCommentTool::class, [
            ...$values,
            'quote' => 'Copy the **database**',
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseCount('comments', 1);
        $this->assertDatabaseHas('comments', ['quote' => 'Copy the database']);
    }
}
