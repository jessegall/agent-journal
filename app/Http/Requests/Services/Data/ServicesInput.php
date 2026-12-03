<?php

declare(strict_types=1);

namespace App\Http\Requests\Services\Data;

use App\Http\Requests\Services\Enums\ServiceGroup;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which tab of the Services page to read.
 */
#[TypeScript]
final class ServicesInput extends Data
{
    public function __construct(public readonly ServiceGroup $group) {}
}
