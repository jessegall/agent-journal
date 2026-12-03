<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use Spatie\LaravelData\Dto;

final class WorkspaceReadReference extends Dto
{
    public function __construct(public readonly string $key) {}
}
