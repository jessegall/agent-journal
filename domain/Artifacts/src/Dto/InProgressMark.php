<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use Carbon\CarbonImmutable;

/**
 * Which screens of an artifact an agent still works on, and until when that holds at the latest.
 */
final readonly class InProgressMark
{
    /**
     * What stands in place of a name for every screen of the artifact.
     */
    public const string ALL_SCREENS = '*';

    /**
     * How long, in minutes, a mark holds at most.
     */
    public const int MINUTES_LIMIT = 60;

    /**
     * @param  string  $actorId  the agent that works on them
     * @param  list<string>  $screens  their names
     * @param  CarbonImmutable  $until
     */
    public function __construct(
        public string $actorId,
        public array $screens,
        public CarbonImmutable $until,
    ) {}

    /**
     * The mark an agent sets now.
     *
     * @param  string  $actorId
     * @param  list<string>  $screens
     * @return self
     */
    public static function from(string $actorId, array $screens): self
    {
        $until = CarbonImmutable::now()->addMinutes(self::MINUTES_LIMIT);

        return new self($actorId, array_values(array_unique($screens)), $until);
    }
}
