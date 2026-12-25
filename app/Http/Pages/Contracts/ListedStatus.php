<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Data\ListItemGroupData;
use BackedEnum;

/**
 * A status by which the records of a list stand in groups, the same on their page and in the panel beside a chat.
 */
interface ListedStatus extends BackedEnum
{
    /**
     * The group the records of the status stand in, which several statuses may share.
     */
    public function group(): ListItemGroupData;
}
