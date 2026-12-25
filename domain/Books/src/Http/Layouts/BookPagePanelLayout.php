<?php

declare(strict_types=1);

namespace Domain\Books\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Requests\WrittenTextRequest;
use App\Http\Screens\Attributes\ParentPage;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Events\BookPageEvent;
use Domain\Books\Http\Pages\BookPageShowPage;
use Override;

/**
 * A page of a book with something open: each is a child page of its own.
 */
#[ParentPage(BookPageShowPage::class)]
abstract class BookPagePanelLayout extends BookPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function panel(): Option
    {
        return new Some($this->openPanel());
    }

    /**
     * What this page opens.
     */
    abstract protected function openPanel(): BookPagePanel;

    /**
     * The request that names the text of the page.
     */
    final protected function textRequest(): WrittenTextRequest
    {
        return $this->request;
    }

    /**
     * The name the routes of a page begin with.
     */
    final protected function routeName(): string
    {
        return 'books.pages';
    }

    /**
     * The route values of the page.
     *
     * @return array<string, string>
     */
    final protected function routeValues(): array
    {
        return [
            'book' => $this->book()->id,
            'page' => $this->request->record()->id,
        ];
    }

    /**
     * The event groups that change the page.
     *
     * @return list<class-string>
     */
    final protected function reloadSignals(): array
    {
        return [BookPageEvent::class];
    }
}
