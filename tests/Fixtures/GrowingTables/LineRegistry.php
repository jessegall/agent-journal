<?php

declare(strict_types=1);

namespace Tests\Fixtures\GrowingTables;

use App\Engine\Domains\Attributes\Registers;

#[Registers(models: ['forgotten_line' => ForgottenLine::class], extensions: [...self::PRUNABLE])]
final class LineRegistry
{
    private const array PRUNABLE = [PrunedLine::class];
}
