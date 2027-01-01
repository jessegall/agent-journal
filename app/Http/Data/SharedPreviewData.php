<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page a reader would get, as the person who shares reviews it.
 */
#[TypeScript]
final class SharedPreviewData extends JournalData
{
    /**
     * @param  string  $copyId  what an approval names
     * @param  string  $manifest  what an approval confirms
     * @param  string  $html  the file as a reader gets it
     * @param  string  $text  every word of the file, long runs of spaces and empty lines shortened
     * @param  list<string>  $omissions  what was left out, one line each
     * @param  string  $origin  the address a link would show it at
     */
    public function __construct(
        public readonly string $copyId,
        public readonly string $manifest,
        public readonly string $html,
        public readonly string $text,
        public readonly array $omissions,
        public readonly string $origin,
    ) {}
}
