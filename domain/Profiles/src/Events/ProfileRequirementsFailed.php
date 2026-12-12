<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * An agent stopped while requirements of its profile had not passed, after it was sent back to them several times.
 */
final readonly class ProfileRequirementsFailed implements ProfileEvent
{
    /**
     * @param  list<string>  $requirementNames  the requirements that had not passed
     */
    public function __construct(
        public string $profileId,
        public int $number,
        public string $actorId,
        public array $requirementNames,
    ) {}
}
