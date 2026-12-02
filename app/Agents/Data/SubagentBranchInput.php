<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The branch of a root's tree to read: the root, the parent whose children are listed, and the cursor of the next page
 * once the first was read.
 */
#[TypeScript]
final class SubagentBranchInput extends Data
{
    public function __construct(
        public readonly string $rootId,
        public readonly string $parentId,
        public readonly string|null $cursor = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'rootId' => [
                'required',
                'string',
                'max:64',
            ],
            'parentId' => [
                'required',
                'string',
                'max:64',
            ],
            'cursor' => [
                'nullable',
                'string',
                'max:4096',
            ],
        ];
    }
}
