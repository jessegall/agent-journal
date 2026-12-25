<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Commands;

use App\Engine\Bus\Attributes\Target;
use Tests\Fixtures\ToolPolicies\Models\Shelf;

final readonly class MoveShelfCommand
{
    public function __construct(
        #[Target(Shelf::class)]
        public string $shelfId,
    ) {}
}
