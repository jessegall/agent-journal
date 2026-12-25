<?php

declare(strict_types=1);

namespace Domain\Books\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\TextWordsOffer;
use Domain\Books\Data\PageQuestionData;
use Domain\Books\Http\Support\BookReader;
use Domain\Books\Models\BookPage;
use Domain\Chat\ChatDomain;
use Override;

/**
 * Offers to quote words chosen on a page of a book in the chat with its writer.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class PageQuestionOffer implements TextWordsOffer
{
    public function __construct(private BookReader $reader) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offerOn(RecordReference $record): Option
    {
        if (! $record->isOf(BookPage::class)) {
            return new None();
        }

        return BookPage::findById($record->id)->flatMap($this->questionOn(...));
    }

    /**
     * The question about words of the page; none without a chat with the writer of its book.
     *
     * @param  BookPage  $page
     * @return Option<PageQuestionData>
     */
    private function questionOn(BookPage $page): Option
    {
        return $this->reader->writerChatOf($page->book)->map(PageQuestionData::onPage($page->title, ?));
    }
}
