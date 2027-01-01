<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\TakeGuestRequest;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Does what a guest asked for.
 *
 * @extends Command<bool>
 */
#[Atomic]
#[InternalCommand]
final readonly class TakeGuestRequestCommand extends Command
{
    public function __construct(public string $requestId) {}
}
