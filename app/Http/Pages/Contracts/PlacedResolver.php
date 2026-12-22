<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Records\RecordReference;

/**
 * A resolver of a live value about one record: the value is read again after changes in that record of groups placed
 * in records, and after any change of the other groups it names.
 */
interface PlacedResolver
{
    /**
     * The record the value is about.
     */
    public function place(): RecordReference;
}
