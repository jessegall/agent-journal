<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing;

use App\Deprecated\Http\Requests\DataFormRequest;
use App\Deprecated\Sharing\Data\ShareFiltersData;
use Illuminate\Container\Attributes\Scoped;

/**
 * The filters of the owner's list of shares, from the query string.
 *
 * @extends DataFormRequest<ShareFiltersData>
 *
 * @deprecated
 */
#[Scoped]
final class ShareListRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ShareFiltersData::class;
    }
}
