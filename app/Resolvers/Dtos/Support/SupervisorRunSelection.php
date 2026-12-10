<?php

declare(strict_types=1);

namespace App\Resolvers\Dtos\Support;

/**
 * The sharing supervisor run a caller asks about, by its id.
 *
 * @deprecated
 */
final readonly class SupervisorRunSelection
{
    public function __construct(public string $runId) {}
}
