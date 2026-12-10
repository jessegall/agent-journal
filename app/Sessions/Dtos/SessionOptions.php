<?php

declare(strict_types=1);

namespace App\Sessions\Dtos;

use App\Drivers\DriverKey;
use Spatie\LaravelData\Dto;

/**
 * What a session runs on: its driver, the account of that driver, and the model and effort chosen.
 *
 * @deprecated
 */
final class SessionOptions extends Dto
{
    public function __construct(
        public readonly DriverKey $driver,
        public readonly string $accountId,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    public function withEffort(string $effort): self
    {
        return new self($this->driver, $this->accountId, $this->model, $effort);
    }
}
