<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Sharing;

use App\Http\Pages\Resolver;
use App\Http\Requests\Sharing\SaveSharePreviewRequest;
use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;

/**
 * The root record of a share preview being saved, from the name its route gives, such as doc 12.
 *
 * @extends Resolver<RecordIdentity>
 */
final class SharePreviewRootResolver extends Resolver
{
    public function __construct(
        private readonly SaveSharePreviewRequest $request,
        private readonly RecordRepository $records,
    ) {}

    public function resolve(): RecordIdentity
    {
        return $this->records->identify(RecordReference::parse($this->request->rootReference()));
    }
}
