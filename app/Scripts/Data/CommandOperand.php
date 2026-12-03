<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use Spatie\LaravelData\Dto;

final class CommandOperand extends Dto
{
    public function __construct(public readonly string $key) {}
}
