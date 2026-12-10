<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Concerns;

use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Records\RecordDescription;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @deprecated
 */
trait HasRecordDescription
{
    /** @return Attribute<RecordDescription, never> */
    protected function recordDescription(): Attribute
    {
        return Accessor::get(fn () => new RecordDescription($this->title, $this->brief, $this->revision));
    }
}
