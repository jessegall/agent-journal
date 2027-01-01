<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Records;
use App\Engine\Records\RecordReference;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The links between records: how another domain makes one.
 */
#[Scoped]
#[Bind(Records\LinkWriter::class)]
interface LinkWriter
{
    /**
     * Links the two records, and keeps a link they have; refused unless whoever acts may change the source and read the
     * target. A target without a policy, such as a task, is read by everyone who finds it in search.
     */
    public function link(RecordReference $source, RecordReference $target): void;
}
