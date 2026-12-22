<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to an image of toolkits.
 */
interface ToolkitImageEvent extends BusMessage
{
    /**
     * The id of the image the event is about.
     */
    public string $imageId { get; }
}
