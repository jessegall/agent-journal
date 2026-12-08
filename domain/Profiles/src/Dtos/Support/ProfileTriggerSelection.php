<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos\Support;

use App\Actors\ActorReference;

/**
 * The profile runs a caller asks about: the actor's runs on one piece of work, and the trigger that asks.
 */
final readonly class ProfileTriggerSelection
{
    public function __construct(
        public ActorReference $actor,
        public string $work,
        public string $reference,
    ) {}
}
