<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One labelled value of a record a reader shows, such as a record's status.
 */
#[TypeScript]
final class ReaderFieldData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $value,
    ) {}
}
