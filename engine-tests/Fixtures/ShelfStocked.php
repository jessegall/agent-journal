<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A shelf was made in the test domain.
 */
final readonly class ShelfStocked implements BusMessage
{
    public function __construct(public string $shelfId) {}
}
