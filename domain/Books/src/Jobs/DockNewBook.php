<?php

declare(strict_types=1);

namespace Domain\Books\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Books\Models\Book;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\DocksNewRecord;
use Override;

/**
 * Docks a new book in the chat its writer works in.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewBook implements Job
{
    use DocksNewRecord;

    public function __construct(public string $bookId) {}

    /**
     * The new book.
     */
    #[Override]
    protected function record(): RecordReference
    {
        return RecordReference::to(Book::class, $this->bookId);
    }
}
