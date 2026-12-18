<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Reads a book through its box.
 *
 * @extends Command<BoxResource>
 */
final readonly class FindBookCommand extends Command
{
    public function __construct(
        #[Target(Box::class)]
        public string $boxId,
        #[Child(Book::class)]
        public string $bookId,
    ) {}
}
