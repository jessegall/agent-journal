<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

/**
 * An image was made.
 */
final readonly class ToolkitImageCreated implements ToolkitImageEvent
{
    public function __construct(public string $imageId) {}
}
