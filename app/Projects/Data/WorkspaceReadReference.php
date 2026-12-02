<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Dto;

final class WorkspaceReadReference extends Dto
{
    public function __construct(public readonly string $key) {}
}
