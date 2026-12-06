<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Handover\OneTimeCode;
use App\Http\Pages\Resolver;
use Domain\Integrations\Http\Requests\HandOverGithubLoginRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The keyed digest of the one-time code a GitHub login handover sends: the code itself is never kept.
 *
 * @extends Resolver<string>
 */
#[Scoped]
final class HandoverCodeDigestResolver extends Resolver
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
