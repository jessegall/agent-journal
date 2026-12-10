<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos;

use App\Deprecated\Drivers\Contracts\TerminalDriver;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class TerminalDriverEntry extends Dto
{
    /**
     * @param  list<string>  $models
     * @param  list<string>  $efforts
     */
    public function __construct(
        public readonly string $command,
        public readonly string $label,
        public readonly array $models,
        public readonly array $efforts,
        public readonly string $defaultModel,
        public readonly string $defaultEffort,
    ) {}

    public static function fromDriver(TerminalDriver $driver): self
    {
        return new self(
            $driver->hostCommand(),
            $driver->label(),
            $driver->models(),
            $driver->efforts(),
            $driver->defaultModel(),
            $driver->defaultEffort(),
        );
    }
}
