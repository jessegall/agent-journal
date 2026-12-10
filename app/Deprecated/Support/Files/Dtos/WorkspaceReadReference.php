<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Dtos;

use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class WorkspaceReadReference extends Dto
{
    public function __construct(public readonly string $key) {}
}
