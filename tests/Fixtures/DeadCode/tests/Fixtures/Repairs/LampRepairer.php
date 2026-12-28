<?php

declare(strict_types=1);

namespace Tests\Fixtures\Repairs;

use Domain\Lamps\Contracts\LampsApi;

/**
 * A fixture that is no extension, which does not count as a user of an Api.
 */
final readonly class LampRepairer
{
    public function __construct(private LampsApi $lamps) {}

    public function repair(string $lampId): void
    {
        $this->lamps->repair($lampId);
    }
}
