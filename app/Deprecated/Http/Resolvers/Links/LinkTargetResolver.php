<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Links;

use App\Deprecated\Http\Requests\Links\LinkRecordsRequest;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\RecordReference;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The record a link points to, from the name the request gives it, such as task 7.
 *
 * @extends AbstractResolver<RecordIdentity>
 */
#[Scoped]
final class LinkTargetResolver extends AbstractResolver
{
    public function __construct(
        private readonly LinkRecordsRequest $request,
        private readonly RecordRegistry $records,
    ) {}

    protected function resolveValue(): RecordIdentity
    {
        return $this->records->identify(RecordReference::parse($this->request->targetReference()));
    }
}
