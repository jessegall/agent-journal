<?php

declare(strict_types=1);

namespace App\Records\Concerns;

use App\Records\ProjectRecordMetadata;
use App\Records\RecordNumber;
use App\Support\Eloquent\Accessor;
use Illuminate\Database\Eloquent\Casts\Attribute;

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
