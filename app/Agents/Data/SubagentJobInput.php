<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One job of a root's tree to open.
 */
#[TypeScript]
final class SubagentJobInput extends Data
{
    public function __construct(
        public readonly string $rootId,
        public readonly string $jobId,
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
            'jobId' => [
                'required',
                'string',
                'max:64',
            ],
        ];
    }
}
