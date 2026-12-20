<?php

declare(strict_types=1);

namespace Domain\Toolkits\Attributes;

use Attribute;
use Domain\Toolkits\Enums\ToolkitEditorMode;

/**
 * Says what saving a toolkit dialog makes.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class EditorMode
{
    public function __construct(public ToolkitEditorMode $mode) {}
}
