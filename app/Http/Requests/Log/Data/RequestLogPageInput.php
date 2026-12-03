<?php

declare(strict_types=1);

namespace App\Http\Requests\Log\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which requests of the log to read: the filters the page shows, and the oldest request already read when the next
 * older page is asked for.
 */
#[TypeScript]
final class RequestLogPageInput extends Data
{
    public function __construct(
        public readonly int|null $statusClass = null,
        public readonly string|null $method = null,
        public readonly string|null $search = null,
        public readonly string|null $actorType = null,
        public readonly bool $isSlowOnly = false,
        #[Ulid]
        public readonly string|null $beforeId = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'statusClass' => [
                'nullable',
                'integer',
                'between:1,5',
            ],
            'method' => [
                'nullable',
                'string',
                'max:10',
            ],
            'search' => [
                'nullable',
                'string',
                'max:200',
            ],
            'actorType' => [
                'nullable',
                'string',
                'max:64',
            ],
            'isSlowOnly' => ['boolean'],
            'beforeId' => [
                'nullable',
                'string',
                'max:64',
            ],
        ];
    }
}
