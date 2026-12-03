<?php

declare(strict_types=1);

namespace App\Http\Requests\Services\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One service on the Services page: its name, whether it runs, its state in one word (running, stopped, unhealthy,
 * missing, exited) and Docker's own line about it where Docker gives one.
 */
#[TypeScript]
final class ServiceRowData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly bool $isRunning,
        public readonly string $state,
        public readonly string|null $detail,
    ) {}
}
