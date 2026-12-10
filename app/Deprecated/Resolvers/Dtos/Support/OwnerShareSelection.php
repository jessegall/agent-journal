<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

/**
 * The share a caller asks for: the user that granted it and its id.
 *
 * @deprecated
 */
final readonly class OwnerShareSelection
{
    public function __construct(public string $userId, public string $shareId) {}
}
