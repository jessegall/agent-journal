<?php

declare(strict_types=1);

namespace Tests\Fixtures\GrowingTables;

use App\Engine\Domains\Attributes\Registers;

#[Registers(extensions: [PrunedLine::class])]
final class LineRegistry {}
