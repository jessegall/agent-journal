<?php

declare(strict_types=1);

namespace App\Records\Concerns;

use App\Records\RecordDescription;
use App\Support\Eloquent\Accessor;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasRecordDescription
{
    /** @return Attribute<RecordDescription, never> */
    protected function recordDescription(): Attribute
    {
        return Accessor::get(fn () => new RecordDescription($this->title, $this->brief, $this->revision));
    }
}
