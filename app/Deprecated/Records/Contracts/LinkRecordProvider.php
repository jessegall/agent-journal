<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

/**
 * A domain whose records can be linked and read through Core: each record type's link alias with its provider.
 *
 * @deprecated
 */
interface LinkRecordProvider
{
    /**
     * @return array<string, class-string<RecordProvider>>
     */
    public function linkRecords(): array;
}
