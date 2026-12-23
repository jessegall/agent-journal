<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use Domain\Toolkits\Enums\ImageStatus;

/**
 * An image got another name or other toolkits, or its build started or ended, at its version and status.
 */
final readonly class ToolkitImageUpdated implements ToolkitImageEvent
{
    public function __construct(public string $imageId, public int $version, public ImageStatus $status) {}
}
