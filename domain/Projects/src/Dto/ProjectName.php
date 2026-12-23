<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

/**
 * The name and short name of a project, identified by its id.
 */
final readonly class ProjectName
{
    public function __construct(public string $id, public string $name, public string $shortName) {}
}
