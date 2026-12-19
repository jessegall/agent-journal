<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Domain\Projects\Enums\DockerAction;

/**
 * What the owner does with the project's own Docker.
 */
final class ChangeProjectDockerData extends CommandData
{
    public function __construct(public readonly DockerAction $action) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(DockerAction $action): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
