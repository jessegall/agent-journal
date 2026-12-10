<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

use App\Deprecated\Records\Dtos\RecordChange;
use Carbon\CarbonImmutable;

/**
 * Lists the records of one subject that were made or changed in a window, so a reader sees what happened there.
 *
 * @deprecated
 */
interface ChangeSource
{
    /**
     * At most a bounded number of the newest changes, newest first.
     *
     * @return list<RecordChange>
     */
    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array;
}
