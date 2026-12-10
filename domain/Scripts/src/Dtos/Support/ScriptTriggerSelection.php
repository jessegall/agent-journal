<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * The script runs a caller asks about: the actor's runs on one piece of work, and the trigger that asks.
 *
 * @deprecated
 */
final readonly class ScriptTriggerSelection
{
    public function __construct(
        public ActorReference $actor,
        public string $work,
        public string $reference,
    ) {}
}
