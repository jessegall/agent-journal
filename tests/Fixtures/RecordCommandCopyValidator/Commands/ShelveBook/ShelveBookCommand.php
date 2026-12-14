<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordCommandCopyValidator\Commands\ShelveBook;

use App\Engine\Bus\Contracts\BusMessage;

final readonly class ShelveBookCommand implements BusMessage
{
    public function __construct(public string $bookId, public string $shelfId) {}
}
