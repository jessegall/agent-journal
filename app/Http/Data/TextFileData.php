<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A picture or file that was just added to a text.
 */
#[TypeScript]
final class TextFileData extends JournalData
{
    public function __construct(
        public readonly string $href,
        public readonly string $name,
        public readonly bool $isImage,
    ) {}
}
