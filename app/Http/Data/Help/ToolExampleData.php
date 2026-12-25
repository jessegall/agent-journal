<?php

declare(strict_types=1);

namespace App\Http\Data\Help;

use App\Engine\Data\JournalData;
use App\Http\Enums\ToolExampleType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands for the value of a field in the example call of a tool.
 */
#[TypeScript]
final class ToolExampleData extends JournalData
{
    public function __construct(public readonly string $text, public readonly ToolExampleType $type) {}
}
