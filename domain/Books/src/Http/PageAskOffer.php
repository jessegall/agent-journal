<?php

declare(strict_types=1);

namespace Domain\Books\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\TextWordsOffer;
use Domain\Books\Data\AskData;
use Domain\Books\Data\AskOfWordsData;
use Domain\Books\Models\BookPage;
use Domain\Chat\ChatDomain;
use Override;

/**
 * Offers to ask the writer of a book about words chosen on a page of it.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class PageAskOffer implements TextWordsOffer
{
    public function __construct(private ChatAskSource $chats) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offerOn(RecordReference $record): Option
    {
        if (! $record->isOf(BookPage::class)) {
            return new None();
        }

        return BookPage::findById($record->id)->flatMap(
            fn (BookPage $page): Option => $this->chats->askAbout($page->book)->map(
                static fn (AskData $ask): AskOfWordsData => AskOfWordsData::onPage($page->title, $ask),
            ),
        );
    }
}
