<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Domain\Chat\Data\AgentChoiceScopeData;
use Domain\Chat\Data\AgentPageCursorData;

/**
 * @deprecated
 */
final readonly class AgentChoiceCursor
{
    public function __construct(
        public AgentChoiceScopeData $scope,
        public int $requestId,
        public AgentPageCursorData $position,
    ) {}

    public function matches(AgentChoiceScopeData $scope, int $requestId): bool
    {
        return $this->requestId === $requestId && $this->scope->toArray() === $scope->toArray();
    }
}
