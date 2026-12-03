<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Shelves\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

final readonly class BookShelved implements Event
{
    use DefersUntilCommit;

    public function __construct(public int $bookId) {}
}
