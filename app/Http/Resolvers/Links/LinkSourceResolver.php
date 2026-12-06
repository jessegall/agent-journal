<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Links;

use App\Http\Requests\Links\LinkRecordsRequest;
use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The record a link starts from, from the name the request gives it, such as doc 12.
 *
 * @extends AbstractResolver<RecordIdentity>
 */
#[Scoped]
final class LinkSourceResolver extends AbstractResolver
{
    public function __construct(
        private readonly LinkRecordsRequest $request,
        private readonly RecordRepository $records,
    ) {}

    protected function resolveValue(): RecordIdentity
    {
        return $this->records->identify(RecordReference::parse($this->request->sourceReference()));
    }
}
