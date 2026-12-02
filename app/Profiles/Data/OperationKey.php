<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use Spatie\LaravelData\Dto;

final class OperationKey extends Dto
{
    public function __construct(public readonly string $key) {}
}
