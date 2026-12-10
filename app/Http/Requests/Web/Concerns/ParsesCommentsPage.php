<?php

declare(strict_types=1);

namespace App\Http\Requests\Web\Concerns;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Support\IdListPage;
use App\Support\Reads\Dtos\PageSize;

/**
 * Reads the page of a record's comments a reader asks for: the first one, or the one after the comment a reload
 * names.
 *
 * @deprecated
 */
trait ParsesCommentsPage
{
    use ParsesOptionalInput;

    public function commentsPage(): IdListPage
    {
        $after = $this->optionalString('commentsAfter');

        return new IdListPage($after, PageSize::of()->records);
    }
}
