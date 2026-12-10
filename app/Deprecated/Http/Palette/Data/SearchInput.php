<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Palette\Data;

use App\Deprecated\Http\Attributes\FromEncodedHeader;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the keyboard palette searches for: the words and the scope they are searched within, how many hits it wants,
 * or the continuation of the page before.
 *
 * @deprecated
 */
#[TypeScript]
final class SearchInput extends Data
{
    /**
     * The header that carries the searched words, URL-encoded, so they never reach the address or the request log.
     */
    public const string WORDS_HEADER = 'X-Journal-Search-Words';

    public function __construct(
        #[FromEncodedHeader(self::WORDS_HEADER)]
        public readonly string $query,
        public readonly string|null $within = null,
        #[Min(1)]
        public readonly int|null $limit = null,
        public readonly string|null $continuation = null,
    ) {}
}
