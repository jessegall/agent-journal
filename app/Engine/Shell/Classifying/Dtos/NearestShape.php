<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Classifying\Enums\Action;

/**
 * The labelled shape nearest to a segment's shape, with its program, its actions and how similar it is.
 */
final class NearestShape extends JournalDto
{
    /**
     * @param  string  $shape
     * @param  string  $program
     * @param  list<Action>  $actions
     * @param  float  $similarity
     */
    public function __construct(
        public readonly string $shape,
        public readonly string $program,
        public readonly array $actions,
        public readonly float $similarity,
    ) {}

    /**
     * The nearest shape a record of the nearest shape function gives.
     *
     * @param  object{shape: string, program: string, actions: string, similarity: float|string|null}  $record
     * @return self
     */
    public static function fromRecord(object $record): self
    {
        $names = explode(',', $record->actions);
        $values = array_filter($names);
        $actions = array_map(Action::from(...), $values);
        $actions = array_values($actions);

        return new self($record->shape, $record->program, $actions, (float) $record->similarity);
    }
}
