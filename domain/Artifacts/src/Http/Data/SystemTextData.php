<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A titled part of the README of a component.
 */
#[TypeScript]
final class SystemTextData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $html,
        public readonly int $rows,
    ) {}
}
