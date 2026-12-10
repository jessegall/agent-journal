<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos\Support;

/**
 * The project a caller asks for by its key, such as the journal's own project.
 *
 * @deprecated
 */
final readonly class ProjectKeySelection
{
    public function __construct(public string $key) {}
}
