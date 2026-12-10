<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ListenerRun extends Dto
{
    public function __construct(public readonly string $listener, public readonly object $event) {}
}
