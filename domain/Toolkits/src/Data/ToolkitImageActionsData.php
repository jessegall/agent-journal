<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Http\Data\RecordActionsData;
use Domain\Toolkits\Commands\DeleteToolkitImage\DeleteToolkitImageCommand;
use Domain\Toolkits\Models\ToolkitImage;

/**
 * What can be done with an image from its menu; its own page changes and builds it in place.
 */
final class ToolkitImageActionsData extends RecordActionsData
{
    /**
     * Deleting the image.
     */
    public static function fromToolkitImage(ToolkitImage $image): self
    {
        return self::of([])->withDelete(
            DeleteToolkitImageCommand::class,
            $image->id,
            __('toolkits.images_page.delete_question', ['name' => $image->name]),
            __('toolkits.images_page.deleted'),
        );
    }
}
