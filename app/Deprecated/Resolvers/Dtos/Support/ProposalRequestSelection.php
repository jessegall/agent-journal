<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * The rule proposal a caller asks for: the project, and the author and request id that opened it.
 *
 * @deprecated
 */
final readonly class ProposalRequestSelection
{
    public function __construct(
        public string $projectId,
        public ActorReference $author,
        public string $requestId,
    ) {}
}
