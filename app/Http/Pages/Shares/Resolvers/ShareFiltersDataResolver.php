<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Sharing\ShareListRequest;
use App\Sharing\Data\ShareFiltersData;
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
