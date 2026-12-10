<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The local export requested or the external project linked by a confirmation. 
 * @deprecated
 */
#[TypeScript]
final class ConfirmedProjectExport extends Data
{
    private function __construct(
        public readonly string|null $exportKey = null,
        public readonly string|null $projectId = null,
    ) {}

    public static function requested(string $exportKey): self
    {
        return new self($exportKey);
    }

    public static function linked(string $projectId): self
    {
        return new self(null, $projectId);
    }
}
