<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of what a zip holds.
 */
#[TypeScript]
final class ZipLineData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $detail,
        public readonly string $note,
    ) {}
}
