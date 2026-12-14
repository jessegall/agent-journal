<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordCommandCopyValidator\Commands\LendBook;

use App\Engine\Bus\Contracts\BusMessage;

final readonly class LendBookCommand implements BusMessage
{
    public function __construct(public string $bookId) {}
}
