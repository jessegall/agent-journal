<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Profiles\Dto\NamedImage;

/**
 * An image as a row of the Images view: its profile, its toolkits or what went wrong, and its state on its icon.
 */
final class ImageListItemData extends ListPageItemData
{
    /**
     * The image of a profile as a row.
     */
    public static function fromNamedImage(NamedImage $named): ListPageItemData
    {
        $status = $named->image->status();

        return self::of($named->profileId, $named->name, Icon::Layers, $named->href)
            ->withLine($named->image->listLine())
            ->withMark($status->mark()->value, $status->label());
    }
}
