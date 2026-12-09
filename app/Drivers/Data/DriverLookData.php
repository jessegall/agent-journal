<?php

declare(strict_types=1);

namespace App\Drivers\Data;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\DriverKey;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Enums\SignInCodeDirection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a driver looks and what it offers on the page: its name and mark, its sign-in code's direction, and the models
 * and efforts an agent of it starts with.
 */
#[TypeScript]
final class DriverLookData extends Data
{
    /**
     * @param  list<string>  $aliases
     * @param  list<string>  $models
     * @param  list<string>  $efforts
     */
    public function __construct(
        public readonly DriverKey $family,
        public readonly DriverKey $accountsDriver,
        public readonly string $label,
        public readonly array $aliases,
        public readonly string $markUrl,
        public readonly MarkTone $markTone,
        public readonly SignInCodeDirection $signInCode,
        public readonly array $models,
        public readonly array $efforts,
        public readonly string $defaultEffort,
    ) {}

    public static function fromDriver(AgentDriver $driver): self
    {
        return new self(
            family: $driver->key(),
            accountsDriver: $driver->accountsDriver(),
            label: $driver->label(),
            aliases: [],
            markUrl: $driver->markUrl(),
            markTone: $driver->markTone(),
            signInCode: $driver->signInCode(),
            models: $driver->models(),
            efforts: $driver->efforts(),
            defaultEffort: $driver->defaultEffort(),
        );
    }
}
