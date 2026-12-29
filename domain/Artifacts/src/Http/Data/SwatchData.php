<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One colour of a design system.
 */
#[TypeScript]
final class SwatchData extends JournalData
{
    public function __construct(public readonly string $name, public readonly string $color) {}
}
