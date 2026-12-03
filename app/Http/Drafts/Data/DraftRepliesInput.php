<?php

declare(strict_types=1);

namespace App\Http\Drafts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The noun a guided draft is for and the answers given to its three questions.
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
    public function __construct(public readonly string $noun, public readonly array $replies) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'noun' => [
                'required',
                'string',
                'max:64',
            ],
            'replies' => [
                'required',
                'array',
                'list',
                'size:'.self::REPLY_COUNT,
            ],
            'replies.*' => [
                'required',
                'string',
                'max:'.self::REPLY_CHARACTER_LIMIT,
            ],
        ];
    }
}
