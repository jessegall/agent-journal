<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One design system that can be chosen.
 */
#[TypeScript]
final class SystemOptionData extends JournalData
{
    public function __construct(public readonly string $value, public readonly string $label) {}
}
