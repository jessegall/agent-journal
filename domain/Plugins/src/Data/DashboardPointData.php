<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a kept number was on a day.
 */
#[TypeScript]
final class DashboardPointData extends JournalData
{
    public function __construct(public readonly string $day, public readonly float|int $value) {}
}
