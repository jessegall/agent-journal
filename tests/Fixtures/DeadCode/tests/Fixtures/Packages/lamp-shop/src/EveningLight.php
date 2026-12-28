<?php

declare(strict_types=1);

namespace Domain\LampShop;

use Domain\Lamps\Contracts\LampsApi;

/**
 * Code of an extension, which counts as a user of an Api.
 */
final readonly class EveningLight
{
    public function __construct(private LampsApi $lamps) {}

    public function dimAll(string ...$lampIds): void
    {
        foreach ($lampIds as $lampId) {
            $this->lamps->dim($lampId);
        }
    }
}
