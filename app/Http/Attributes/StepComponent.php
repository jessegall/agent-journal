<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use Attribute;

/**
 * Names the component that draws one step of a dialog, by its path from the resources/js folder of the class it stands on.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class StepComponent
{
    public function __construct(public string $path) {}
}
