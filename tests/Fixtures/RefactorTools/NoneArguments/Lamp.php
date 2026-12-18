<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NoneArguments;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A lamp dimmed with and without the shade its methods default to.
 */
final class Lamp
{
    public function dim(int $by, Option $shade = new None(), Option $colour = new None()): int
    {
        return $by;
    }

    public function paint(Option $shade): int
    {
        return 0;
    }

    /**
     * Dims the lamp in each way a call may give its shade.
     */
    public function switchOff(): int
    {
        return $this->dim(1, new None())
            + $this->dim(2, None::create(), new None())
            + $this->dim(3, new None(), new Some('red'))
            + $this->dim(4)
            + $this->paint(new None());
    }
}
