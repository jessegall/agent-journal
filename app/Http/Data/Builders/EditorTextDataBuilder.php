<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives EditorTextData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait EditorTextDataBuilder
{
    /**
     * A builder of a EditorTextData, one value at a time.
     */
    public static function builder(): EditorTextDataBuilding
    {
        return new EditorTextDataBuilding();
    }
}
