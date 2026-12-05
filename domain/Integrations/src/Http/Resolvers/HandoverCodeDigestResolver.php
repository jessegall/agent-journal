<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Pages\Resolver;
use App\Support\Handover\OneTimeCode;
use Domain\Integrations\Http\Requests\HandOverGithubLoginRequest;

/**
 * The keyed digest of the one-time code a GitHub login handover sends: the code itself is never kept.
 *
 * @extends Resolver<string>
 */
final class HandoverCodeDigestResolver extends Resolver
{
    public function __construct(
        private readonly HandOverGithubLoginRequest $request,
        private readonly OneTimeCode $codes,
    ) {}

    public function resolve(): string
    {
        return $this->codes->digestOf($this->request->code());
    }
}
