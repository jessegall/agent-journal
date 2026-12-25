<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One code example of a reading page: the name above it, the language it is coloured by and its text.
 */
#[TypeScript]
final class ReadingCodeData extends JournalData
{
    /**
     * @param  string  $label
     * @param  string  $code
     * @param  Option<string>  $language
     */
    public function __construct(
        public readonly string $label,
        public readonly string $code,
        public readonly Option $language = new None(),
    ) {}
}
