<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

/**
 * The shell requests a caller asks about, by their canonical operation.
 *
 * @deprecated
 */
final readonly class OperationSelection
{
    public function __construct(public string $operation) {}
}
