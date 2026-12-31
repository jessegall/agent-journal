<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One value of a saved condition as its row shows it.
 */
#[TypeScript]
final class TriggerChipData extends JournalData
{
    public function __construct(public readonly string $text, public readonly bool $isCode = false) {}
}
