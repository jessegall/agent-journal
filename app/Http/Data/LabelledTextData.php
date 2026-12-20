<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A long text under its heading, such as the answer of a request.
 */
#[TypeScript]
final class LabelledTextData extends JournalData
{
    public function __construct(
        public readonly string $heading,
        public readonly string $text,
    ) {}
}
