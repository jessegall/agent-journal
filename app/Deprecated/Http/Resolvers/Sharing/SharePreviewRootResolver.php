<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Sharing;

use App\Deprecated\Http\Requests\Sharing\SaveSharePreviewRequest;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\RecordReference;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The root record of a share preview being saved, from the name its route gives, such as doc 12.
 *
 * @extends AbstractResolver<RecordIdentity>
 */
#[Scoped]
final class SharePreviewRootResolver extends AbstractResolver
{
    public function __construct(
        private readonly SaveSharePreviewRequest $request,
        private readonly RecordRegistry $records,
    ) {}

    protected function resolveValue(): RecordIdentity
    {
        return $this->records->identify(RecordReference::parse($this->request->rootReference()));
    }
}
