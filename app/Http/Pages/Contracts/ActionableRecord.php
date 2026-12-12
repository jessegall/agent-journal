<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Data\RecordActionsData;

/**
 * A record that offers actions of its own, drawn in the context menu of its list item and on its show page.
 */
interface ActionableRecord
{
    /**
     * The actions the record offers, in menu order.
     */
    public function recordActions(): RecordActionsData;
}
