<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Contracts\ToolkitImageContract;

/**
 * An image a new chat's agent can start on in place of its profile's.
 */
final class NewChatImageData extends JournalData
{
    public function __construct(public readonly string $value, public readonly string $label) {}

    /**
     * The choice of an image.
     */
    public static function fromImage(ToolkitImageContract $image): self
    {
        return new self($image->id, $image->name);
    }
}
