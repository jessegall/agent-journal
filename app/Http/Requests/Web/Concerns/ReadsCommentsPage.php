<?php

declare(strict_types=1);

namespace App\Http\Requests\Web\Concerns;

use App\Support\IdListPaging;
use App\Support\Reads\Data\PageSize;

/**
 * Reads the page of a record's comments a reader asks for: the first one, or the one after the comment a reload
 * names.
 */
trait ReadsCommentsPage
{
    public function commentsPage(): IdListPaging
    {
        $after = $this->filled('commentsAfter') ? $this->string('commentsAfter')->toString() : null;

        return new IdListPaging($after, PageSize::of(null)->rows);
    }
}
