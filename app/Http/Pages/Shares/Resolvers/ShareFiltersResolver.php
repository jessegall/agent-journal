<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Sharing\ShareListRequest;
use App\Sharing\Data\ShareFiltersData;

/**
 * The filters the Shares page was asked with.
 *
 * @extends Resolver<ShareFiltersData>
 */
final class ShareFiltersResolver extends Resolver
{
    public function __construct(private readonly ShareListRequest $request) {}

    public function resolve(): ShareFiltersData
    {
        return $this->request->toData();
    }
}
