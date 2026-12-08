<?php

declare(strict_types=1);

namespace App\Projects\Dtos\Support;

/**
 * The project a caller asks for, by its key.
 */
final readonly class ProjectKeySelection
{
    public function __construct(public string $key) {}
}
