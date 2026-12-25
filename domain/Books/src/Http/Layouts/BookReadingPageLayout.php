<?php

declare(strict_types=1);

namespace Domain\Books\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Layouts\ReadingPageLayout;
use Domain\Books\Http\Requests\BookRequest;
use Domain\Books\Http\Support\BookReader;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A book on the reading screen: what every page of it shares is its name and its contents.
 */
abstract class BookReadingPageLayout extends ReadingPageLayout
{
    #[Hidden, FromContainer(BookRequest::class)]
    public BookRequest $request;

    #[Hidden, FromContainer(BookReader::class)]
    public BookReader $reader;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function name(): string
    {
        return $this->request->record()->title;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function contents(): Option
    {
        return new Some($this->reader->contentsOf($this->request->record()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function wayBack(): Option
    {
        return new Some(ReadingLinkData::from([
            'label' => __('books.domain.title'),
            'href' => route('books.index'),
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function hitGroups(): array
    {
        return [];
    }
}
