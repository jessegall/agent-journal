<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;

/**
 * The live handover the request's one-time code names.
 *
 * @extends Resolver<GithubHandover>
 */
final class WaitingGithubHandoverResolver extends Resolver
{
    public function __construct(private readonly HandoverCodeDigestResolver $codeDigest) {}

    /**
     * @throws GithubHandoverRefused when no live handover waits on the code
     */
    public function resolve(): GithubHandover
    {
        $waiting = GithubHandover::findWaitingOn($this->codeDigest->resolve());

        return $waiting->getOrThrow(GithubHandoverRefused::codeUnknown());
    }
}
