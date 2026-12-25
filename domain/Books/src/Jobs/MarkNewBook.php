<?php

declare(strict_types=1);

namespace Domain\Books\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Books\Marks\CreatedBookMark;
use Domain\Books\Mcp\Tools\CreateBookTool;
use Domain\Books\Models\Book;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;

/**
 * Writes in the chat of the run that a book was made, with the title of the book, which opens it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkNewBook implements Job
{
    /**
     * @param  string  $bookId
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(public string $bookId, public Option $origin = new None()) {}

    /**
     * Writes the mark; nothing for a book made outside a run, or one that is gone.
     */
    public function handle(ChatApi $chat): void
    {
        foreach ($this->origin as $origin) {
            foreach (Book::findById($this->bookId) as $book) {
                $chat->mark(
                    $origin,
                    self::class,
                    CreateBookTool::class,
                    $book->id,
                    CreatedBookMark::KEY,
                    $book->title,
                    openedRecord: new Some(RecordReference::of($book)),
                );
            }
        }
    }
}
