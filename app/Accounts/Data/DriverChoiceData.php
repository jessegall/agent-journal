<?php

declare(strict_types=1);

namespace App\Accounts\Data;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Enums\MarkTone;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A driver the owner can add an account for, with what to paste to log the account in and the mark it is shown by.
 */
#[TypeScript]
final class DriverChoiceData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $loginLabel,
        public readonly string $markUrl,
        public readonly MarkTone $markTone,
    ) {}

    public static function fromDriver(AgentDriver $driver): self
    {
        return new self(
            $driver->key(),
            $driver->label(),
            $driver->loginLabel(),
            $driver->markUrl(),
            $driver->markTone(),
        );
    }
}
