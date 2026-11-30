<?php

declare(strict_types=1);

namespace App\Http\Components\Record;

use App\Http\Components\Layout\LayoutTree;
use App\Support\RecordIdentity;
use App\Web\Creation\Buildable;

/** The built layout and record identity for a record page. */
final class RecordLayoutData
{
    /** @use Buildable<RecordLayoutDataFields> */
    use Buildable;

    protected const string FIELDS = RecordLayoutDataFields::class;

    public function __construct(
        public readonly LayoutTree $shown,
        public readonly RecordIdentity $record,
    ) {}
}
