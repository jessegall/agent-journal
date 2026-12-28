<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An actor read a skill, which changes nothing the pages of skills show.
 */
final readonly class SkillRead implements BusMessage
{
    public function __construct(public string $skillId, public string $readerId, public string $name) {}
}
