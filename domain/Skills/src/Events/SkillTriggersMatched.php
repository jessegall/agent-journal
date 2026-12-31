<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to an agent that asks it to read skills.
 */
final readonly class SkillTriggersMatched implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  array<string, string>  $moments  what happened, by the id of each skill it asks for
     */
    public function __construct(public string $actorId, public array $moments) {}
}
