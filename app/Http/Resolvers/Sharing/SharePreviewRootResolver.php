<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Sharing;

use App\Http\Requests\Sharing\SaveSharePreviewRequest;
use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use App\Support\Resolver\AbstractResolver;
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
        private readonly RecordRepository $records,
    ) {}

    protected function resolveValue(): RecordIdentity
    {
        return $this->records->identify(RecordReference::parse($this->request->rootReference()));
    }
}
