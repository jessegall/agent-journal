<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Http\Responses\ScrolledList;
use Domain\Chat\Data\AgentChoiceScopeData;
use Domain\Chat\Data\AgentPageCursorData;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Data\ScrollReadFailureData;
use Domain\Chat\Enums\ScrollReadStatus;
use Domain\Chat\Http\Pages\Chat\Resolvers\AgentChoicesResolver;
use Domain\Chat\Http\Requests\ChatScrollRequest;
use Inertia\Inertia;
use Inertia\OptionalProp;
use Inertia\ScrollProp;

final readonly class AgentChoiceReader
{
    public function __construct(
        private CurrentActor $actors,
        private ChatScrollRequest $request,
        private ScrollTokenReader $tokens,
        private AgentList $listing,
    ) {}

    public function choices(): OptionalProp
    {
        return Inertia::optional($this->read(...));
    }

    public function tabAgents(): OptionalProp
    {
        return Inertia::optional(fn () => $this->listing->selected($this->request->tabAgents()));
    }

    /** @return ScrollProp<AgentPageData>|ScrollReadFailureData */
    private function read(): ScrollProp|ScrollReadFailureData
    {
        $token = $this->request->cursor(AgentChoicesResolver::AFTER);
        $scope = AgentChoiceScopeData::from($this->request->choiceFilter($this->actors->actor()->text()));
        $requestId = $this->request->requestId();
        $after = $this->cursor($scope, $token, $requestId);

        if ($this->hasUnreadableCursor($token, $after)) {
            return ScrollReadFailureData::from(['status' => ScrollReadStatus::Expired, 'requestId' => $requestId]);
        }

        $choices = AgentChoicesResolver::forScope($scope, $after, $token, $requestId);

        return new ScrolledList($choices, 'id');
    }

    private function cursor(AgentChoiceScopeData $scope, string|null $token, int $requestId): AgentPageCursorData|null
    {
        if ($token === null) {
            return null;
        }

        $cursor = $this->tokens->read($token);

        if ($this->hasUnmatchedCursor($cursor, $scope, $requestId)) {
            return null;
        }

        return $cursor->position;
    }

    /**
     * @phpstan-assert-if-true !=null $token
     * @phpstan-assert-if-true =null $after
     */
    private function hasUnreadableCursor(
        string|null $token = null,
        \Domain\Chat\Data\AgentPageCursorData|null $after = null,
    ): bool
    {
        return $token !== null && $after === null;
    }

    /** @phpstan-assert-if-false =\Domain\Chat\Http\Support\AgentChoiceCursor $cursor */
    private function hasUnmatchedCursor(
        mixed $cursor,
        \Domain\Chat\Data\AgentChoiceScopeData $scope,
        int $requestId,
    ): bool
    {
        return ! $cursor instanceof AgentChoiceCursor || ! $cursor->matches($scope, $requestId);
    }
}
