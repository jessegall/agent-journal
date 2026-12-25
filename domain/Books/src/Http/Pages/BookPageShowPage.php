<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Books\Http\Layouts\BookReadingPageLayout;
use Domain\Books\Http\Requests\BookPageShowRequest;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of a book, with the pages before and after it.
 */
#[TypeScript]
#[Route('/books/{book}/pages/{page}', 'books.pages.show', ['auth'])]
#[PageRequest(BookPageShowRequest::class)]
final class BookPageShowPage extends BookReadingPageLayout
{
    #[Hidden, FromContainer(BookPageShowRequest::class)]
    public BookPageShowRequest $pageRequest;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->pageRequest->page()->title;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function article(): Option
    {
        return new Some($this->reader->articleOf($this->request->record(), $this->pageRequest->page()));
    }
}
