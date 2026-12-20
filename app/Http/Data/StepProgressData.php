<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which step of a dialog is shown, and how many it has.
 */
#[TypeScript]
final class StepProgressData extends JournalData
{
    public function __construct(
        public readonly int $step,
        public readonly int $count,
    ) {}
}
