<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Dto;

use App\Engine\Data\JournalDto;

/**
 * What one occurrence says to one actor; each source has facts of its own.
 */
abstract class TriggerFacts extends JournalDto
{
    public function __construct(public readonly string $actorId) {}
}
