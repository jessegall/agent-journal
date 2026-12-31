<?php

declare(strict_types=1);

namespace Domain\Profiles\Dto;

use Domain\Profiles\Data\DriverChoiceData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileAgentData;

/**
 * What a new profile takes over from the one it starts from.
 */
final readonly class ProfileCopy
{
    /**
     * @param  ProfileAgentData  $agent
     * @param  string  $model
     * @param  string  $effort
     * @param  ProfileAccessData  $access
     * @param  string  $name
     * @param  string  $description
     * @param  string  $brief
     * @param  list<DriverChoiceData>  $choices
     */
    public function __construct(
        public ProfileAgentData $agent,
        public string $model,
        public string $effort,
        public ProfileAccessData $access,
        public string $name,
        public string $description,
        public string $brief,
        public array $choices,
    ) {}
}
