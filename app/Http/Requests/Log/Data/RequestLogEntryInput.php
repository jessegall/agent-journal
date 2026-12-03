<?php

declare(strict_types=1);

namespace App\Http\Requests\Log\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The one request of the log to open.
 */
#[TypeScript]
final class RequestLogEntryInput extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['id' => [
            'required',
            'string',
            'max:64',
        ]];
    }
}
