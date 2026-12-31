<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalDto;
use App\Engine\States\ActorState;

/**
 * What has an agent read the journal again: the line it is told, and the state that holds its tools until it did.
 */
final class JournalReading extends JournalDto
{
    /**
     * @param  string  $line
     * @param  class-string<ActorState>  $state
     * @param  array<string, mixed>  $values  the values the state is built with
     */
    public function __construct(
        public readonly string $line,
        public readonly string $state,
        #[KeyedByName('the name of each value the state is built with')]
        public readonly array $values,
    ) {}
}
