<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Engine\Data\Contracts\ComponentAttribute;
use Attribute;

/**
 * Names the component that draws a dialog, by its path from the resources/js folder of the class it stands on. A dialog
 * takes the one its base class names.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class DialogComponent implements ComponentAttribute
{
    public function __construct(public string $path) {}
}
