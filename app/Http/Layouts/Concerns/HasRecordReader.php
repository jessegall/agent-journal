<?php

declare(strict_types=1);

namespace App\Http\Layouts\Concerns;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;

/**
 * A list page that shows the record its request names beside the list, drawn by the library's record reader from the
 * page's `reader` property and the values of SendsRecordParts around it.
 */
trait HasRecordReader
{
    use SelectsRecord;

    /**
     * The library's record reader beside the list.
     *
     * @return Option<PageComponentData>
     */
    protected function slotComponent(): Option
    {
        return self::recordReader();
    }
}
