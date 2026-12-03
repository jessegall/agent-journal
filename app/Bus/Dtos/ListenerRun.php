<?php

declare(strict_types=1);

namespace App\Bus\Dtos;

use Spatie\LaravelData\Dto;

final class ListenerRun extends Dto
{
    public function __construct(public readonly string $listener, public readonly object $event) {}

    public function listenerClass(): string
    {
        return explode('@', $this->listener, 2)[0];
    }
}
