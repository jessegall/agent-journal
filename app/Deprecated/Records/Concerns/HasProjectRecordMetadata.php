<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Concerns;

use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Records\ProjectRecordMetadata;
use App\Deprecated\Records\RecordNumber;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @deprecated
 */
trait HasProjectRecordMetadata
{
    /** @return Attribute<ProjectRecordMetadata, never> */
    protected function projectRecord(): Attribute
    {
        return Accessor::get(fn () => new ProjectRecordMetadata(
            $this->project_id,
            new RecordNumber($this->number_group_id, $this->number),
            $this->record_metadata,
        ));
    }
}
