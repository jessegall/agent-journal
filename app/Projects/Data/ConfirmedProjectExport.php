<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The local export requested or the external project linked by a confirmation. */
#[TypeScript]
final class ConfirmedProjectExport extends Data
{
    private function __construct(
        public readonly string|null $exportKey,
        public readonly string|null $projectId,
    ) {}

    public static function requested(string $exportKey): self
    {
        return new self($exportKey, null);
    }

    public static function linked(string $projectId): self
    {
        return new self(null, $projectId);
    }
}
