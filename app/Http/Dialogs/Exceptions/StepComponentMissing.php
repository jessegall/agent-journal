<?php

declare(strict_types=1);

namespace App\Http\Dialogs\Exceptions;

use App\Http\Attributes\StepComponent;
use LogicException;

/**
 * Thrown for a step of a dialog that names no component to draw it.
 */
final class StepComponentMissing extends LogicException
{
    /**
     * The failure for the step.
     *
     * @param  class-string  $step
     * @return self
     */
    public static function of(string $step): self
    {
        return new self("{$step} has no ".StepComponent::class.'.');
    }
}
