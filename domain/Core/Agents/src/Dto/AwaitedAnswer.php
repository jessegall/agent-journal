<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use Carbon\CarbonInterface;

/**
 * A message or question of an agent without an answer, as its line in the overview.
 */
final class AwaitedAnswer extends JournalDto
{
    public function __construct(public readonly CarbonInterface $askedAt, public readonly string $line) {}
}
