<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Sharing\ShareListRequest;
use App\Sharing\Data\ShareFiltersData;
use Illuminate\Container\Attributes\Scoped;

/**
 * The filters the Shares page was asked with.
 *
 * @extends Resolver<ShareFiltersData>
 */
#[Scoped]
final class ShareFiltersResolver extends Resolver
{
    public function __construct(private readonly ShareListRequest $request) {}

    protected function resolveValue(): ShareFiltersData
    {
        return $this->request->toData();
    }
}
