<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Http\Pages\DocumentCommentsPage;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(DocumentCommentsPage::class)]
final class DocumentCommentsPageTest extends EngineTestCase
{
    use SeedsDocuments;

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
}
