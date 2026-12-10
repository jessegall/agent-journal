<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Drafts\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The noun whose guided draft questions are asked for.
 *
 * @deprecated
 */
#[TypeScript]
final class DraftQuestionsInput extends Data
{
    public function __construct(#[Max(64)]
        public readonly string $noun) {}
}
