<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One part of a design system that agents get, such as its values.
 */
#[TypeScript]
final class SystemGetData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $detail,
        public readonly string $value,
        public readonly bool $isGiven,
    ) {}
}
