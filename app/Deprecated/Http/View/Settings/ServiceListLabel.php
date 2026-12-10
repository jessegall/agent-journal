<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Settings;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ServiceListLabel extends Data
{
    public function __construct(
        public readonly string $engine,
        public readonly string $agents,
        public readonly string $updating,
        public readonly string $missing,
        public readonly string $down,
        public readonly string $running,
    ) {}
}
