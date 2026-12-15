<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignWrites\Library;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Command;

#[Atomic]
final readonly class RenameShelfCommand extends Command
{
    public function __construct(public string $shelfId) {}
}
