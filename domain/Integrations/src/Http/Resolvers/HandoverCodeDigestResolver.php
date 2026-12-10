<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Domain\Integrations\Http\Requests\HandOverGithubLoginRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The keyed digest of the one-time code a GitHub login handover sends: the code itself is never kept.
 *
 * @extends AbstractResolver<string>
 */
#[Scoped]
final class HandoverCodeDigestResolver extends AbstractResolver
{
    public function __construct(
        private readonly HandOverGithubLoginRequest $request,
        private readonly OneTimeCode $codes,
    ) {}

    protected function resolveValue(): string
    {
        return $this->codes->digestOf($this->request->code());
    }
}
