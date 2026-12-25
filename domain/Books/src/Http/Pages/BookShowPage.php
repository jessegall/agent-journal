<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Books\Http\Layouts\BookReadingPageLayout;
use Domain\Books\Http\Requests\BookShowRequest;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The front of a book, with its contents beside it.
 */
#[TypeScript]
#[PageRequest(BookShowRequest::class)]
#[Route('/books/{book}', 'books.show', ['auth'])]
final class BookShowPage extends BookReadingPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->request->record()->title;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function article(): Option
    {
        return new Some($this->reader->frontOf($this->request->record()));
    }
}
