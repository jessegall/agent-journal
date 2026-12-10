<?php

declare(strict_types=1);

namespace App\Http\Layouts\Concerns;

use PhpOption\Option;
use PhpOption\Some;

/**
 * A list page about one record: the item chosen beside the list is the record its request names, read from the page's
 * `request` property.
 */
trait SelectsRecord
{
    /**
     * The key of the record the page's request names.
     *
     * @return Option<string>
     */
    protected function selectedRecordKey(): Option
    {
        $recordId = $this->request->recordId();

        return Some::create($recordId);
    }
}
