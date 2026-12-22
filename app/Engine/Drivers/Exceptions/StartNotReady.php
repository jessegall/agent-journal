<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Enums\StartStep;

/**
 * Refuses the start of an agent while something it needs is still being made, such as its folder or its image; the start
 * works once that is ready.
 */
abstract class StartNotReady extends DomainRefusal
{
    /**
     * How long it can take until the start works, in seconds.
     */
    abstract public function secondsUntilReady(): int;

    /**
     * The step of the start that is still being worked on.
     */
    public function step(): StartStep
    {
        if ($this->waitsForImage()) {
            return StartStep::BuildImage;
        }

        return StartStep::CopyProject;
    }

    /**
     * Whether an image is still being built; the agent's folder is still being prepared otherwise.
     */
    abstract protected function waitsForImage(): bool;
}
