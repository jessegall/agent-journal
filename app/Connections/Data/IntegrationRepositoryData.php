<?php

declare(strict_types=1);

namespace App\Connections\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One repository a connected account can read: its path, its canonical clone address on the account's instance and
 * whether it is private. Nothing else of the provider's answer is kept.
 */
#[TypeScript]
final class IntegrationRepositoryData extends Data
{
    public function __construct(
        public readonly string $path,
        public readonly string $address,
        public readonly bool $isPrivate,
    ) {}
}
