<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Services\Data;

use App\Deprecated\Http\Requests\Services\Enums\ServiceGroup;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which service's log to read: its group and its name.
 *
 * @deprecated
 */
#[TypeScript]
final class ServiceLogInput extends Data
{
    public function __construct(
        public readonly ServiceGroup $group,
        #[Max(200), Regex('/^[A-Za-z0-9][A-Za-z0-9_.-]*$/')]
        public readonly string $name,
    ) {}
}
