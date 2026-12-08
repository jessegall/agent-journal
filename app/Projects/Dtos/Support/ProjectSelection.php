<?php

declare(strict_types=1);

namespace App\Projects\Dtos\Support;

/**
 * The project a caller asks about, by its id.
 */
final readonly class ProjectSelection
{
    public function __construct(public string $projectId) {}
}
