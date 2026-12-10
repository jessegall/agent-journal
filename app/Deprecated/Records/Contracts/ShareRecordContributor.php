<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

use App\Deprecated\Records\Dtos\ShareRecordDefinition;

/**
 * A domain whose records can be shared: each record type's alias with its model, provider and capabilities.
 *
 * @deprecated
 */
interface ShareRecordContributor
{
    /**
     * @return list<ShareRecordDefinition>
     */
    public function shareRecords(): array;
}
