<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which repositories to read: the page, and the words their names are searched by.
 */
#[TypeScript]
final class RepositoryPageInput extends Data
{
    public function __construct(
        public readonly int $page = 1,
        public readonly string $words = '',
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'page' => ['integer', 'between:1,100'],
            'words' => ['string', 'max:100'],
        ];
    }
}
