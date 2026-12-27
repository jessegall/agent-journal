<?php

declare(strict_types=1);

namespace Domain\Books\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Books\Marks\CreatedBookMark;
use Domain\Books\Mcp\Tools\CreateBookTool;
use Domain\Books\Models\Book;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\MarksRecord;
use Domain\Chat\Dto\RecordLine;
use Override;

/**
 * Writes in the chat of the run that a book was made, with the title of the book, which opens it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkNewBook implements Job
{
    use MarksRecord;

    /**
     * @param  string  $bookId
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(public string $bookId, public Option $origin = new None()) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): Option
    {
        return Book::findById($this->bookId)->map(self::lineOf(...));
    }

    /**
     * The line of the book, under its title.
     */
    private static function lineOf(Book $book): RecordLine
    {
        return self::lineAbout(RecordReference::of($book), $book->title, CreateBookTool::class, CreatedBookMark::KEY);
    }
}
