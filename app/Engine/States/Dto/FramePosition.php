<?php

declare(strict_types=1);

namespace App\Engine\States\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * The depth a new frame takes on an actor's stack: the lowest depth is the bottom.
 */
final class FramePosition extends JournalDto
{
    public function __construct(
        public readonly int $depth,
    ) {}

    /**
     * One above the top frame's depth; 0 on an empty stack.
     *
     * @param  Option<int>  $top
     * @return self
     */
    public static function above(Option $top): self
    {
        return new self($top->map(static fn (int $depth): int => $depth + 1)->getOrElse(0));
    }

    /**
     * One below the bottom frame's depth; 0 on an empty stack.
     *
     * @param  Option<int>  $bottom
     * @return self
     */
    public static function below(Option $bottom): self
    {
        return new self($bottom->map(static fn (int $depth): int => $depth - 1)->getOrElse(0));
    }
}
