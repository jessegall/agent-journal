<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Deprecated\Support\Resolver\AbstractResolver;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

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
        $handovers = GithubHandover::query()->acrossActors()->waitingOn($this->codeDigest->resolve());
        $waiting = Option::fromValue($handovers->first());

        return $waiting->getOrThrow(GithubHandoverRefused::codeUnknown());
    }
}
