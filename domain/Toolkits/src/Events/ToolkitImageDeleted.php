<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

/**
 * An image was deleted.
 */
final readonly class ToolkitImageDeleted implements ToolkitImageEvent
{
    public function __construct(public string $imageId) {}
}
