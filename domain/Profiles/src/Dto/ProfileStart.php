<?php

declare(strict_types=1);

namespace Domain\Profiles\Dto;

use Domain\Profiles\Data\ProfileAgentData;

/**
 * What a new profile runs on before anything is chosen.
 */
final readonly class ProfileStart
{
    public function __construct(
        public ProfileAgentData $agent,
        public string $model,
        public string $effort,
    ) {}
}
