<?php

declare(strict_types=1);

namespace Domain\Books\Http\Layouts;

use App\Http\Attributes\DataResolver;
use App\Http\Requests\WrittenTextRequest;
use App\Http\Screens\Attributes\ParentPage;
use Domain\Books\Events\BookPageEvent;
use Domain\Books\Events\BookPagesEvent;
use Domain\Books\Http\Pages\BookPageShowPage;

/**
 * A page of a book with something open: each is a child page of its own.
 */
#[ParentPage(BookPageShowPage::class)]
abstract class BookPagePanelLayout extends BookPageLayout
{
    /**
     * The request that names the text of the page.
     */
    final protected function textRequest(): WrittenTextRequest
    {
        return $this->request;
    }

    /**
     * The names of the events that change the text of this page.
     *
     * @return list<string>
     */
    final protected function textEvents(): array
    {
        $events = [BookPageEvent::class, BookPagesEvent::class];

        return DataResolver::broadcastNamesAt($events, [$this->shownPage()]);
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
}
