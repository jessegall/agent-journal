<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Deprecated\Drivers\Contracts\AgentDriver;
use App\Deprecated\Drivers\DriverKey;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ProfileDriverChoice extends Data
{
    /**
     * @param  list<string>  $models
     * @param  list<string>  $efforts
     */
    public function __construct(
        public readonly DriverKey $key,
        public readonly string $label,
        public readonly array $models,
        public readonly array $efforts,
    ) {}

    public static function fromDriver(AgentDriver $driver): self
    {
        return new self($driver->key(), $driver->label(), $driver->models(), $driver->efforts());
    }
}
