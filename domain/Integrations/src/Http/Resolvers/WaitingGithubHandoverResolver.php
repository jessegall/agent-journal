<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\GithubHandoverResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The live handover the request's one-time code names.
 *
 * @extends AbstractResolver<GithubHandover>
 */
#[Scoped]
final class WaitingGithubHandoverResolver extends AbstractResolver
{
    public function __construct(private readonly HandoverCodeDigestResolver $codeDigest) {}

    /**
     * @throws GithubHandoverRefused when no live handover waits on the code
     */
    protected function resolveValue(): GithubHandover
    {
        $waiting = GithubHandoverResolver::waitingOn($this->codeDigest->resolve())->optional()->resolve();

        return $waiting->getOrThrow(GithubHandoverRefused::codeUnknown());
    }
}
