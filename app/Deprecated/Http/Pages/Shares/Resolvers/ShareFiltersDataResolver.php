<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Shares\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Sharing\ShareListRequest;
use App\Deprecated\Sharing\Data\ShareFiltersData;
use Illuminate\Container\Attributes\Scoped;

/**
 * The filters the Shares page was asked with.
 *
 * @extends PageDataResolver<ShareFiltersData>
 */
#[Scoped]
final class ShareFiltersDataResolver extends PageDataResolver
{
    public function __construct(private readonly ShareListRequest $request) {}

    protected function resolveValue(): ShareFiltersData
    {
        return $this->request->toData();
    }
}
