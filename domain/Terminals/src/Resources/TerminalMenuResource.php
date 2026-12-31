<?php

declare(strict_types=1);

namespace Domain\Terminals\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Terminals\Enums\TerminalMenuState;
use Illuminate\Support\Carbon;

/**
 * A menu of a program with the line that was chosen for it.
 */
#[Generated('resource-shapes')]
final class TerminalMenuResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $program
     * @param  string  $name
     * @param  list<string>  $lines
     * @param  bool  $hasWholeQuestion
     * @param  TerminalMenuState  $state
     * @param  Option<int>  $chosenLine
     * @param  Carbon  $askedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $program,
        public readonly string $name,
        public readonly array $lines,
        public readonly bool $hasWholeQuestion,
        public readonly TerminalMenuState $state,
        public readonly Option $chosenLine,
        public readonly Carbon $askedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
