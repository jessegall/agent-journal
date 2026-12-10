<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Drafts\Data;

use App\Deprecated\Data\Attributes\Rules\TextList;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Size;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The noun a guided draft is for and the answers given to its three questions.
 *
 * @deprecated
 */
#[TypeScript]
final class DraftRepliesInput extends Data
{
    /**
     * The answers a draft takes: one for each of the three questions of a guided entry.
     */
    private const int REPLY_COUNT = 3;

    /**
     * The most characters one answer holds.
     */
    private const int REPLY_CHARACTER_LIMIT = 2000;

    /**
     * @param  list<string>  $replies
     */
    public function __construct(
        #[Max(64)]
        public readonly string $noun,
        #[Size(self::REPLY_COUNT), TextList(self::REPLY_CHARACTER_LIMIT)]
        public readonly array $replies,
    ) {}
}
