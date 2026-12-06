<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Http\Data\ScrollReadFailureData;
use App\Http\Enums\ScrollReadStatus;
use App\Http\Pages\ScrollPageProp;
use Domain\Chat\Data\AgentChoiceScopeData;
use Domain\Chat\Data\AgentPageCursorData;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Http\Pages\Chat\Resolvers\AgentChoicesResolver;
use Domain\Chat\Http\Requests\ChatScrollRequest;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use Inertia\Inertia;
use Inertia\OptionalProp;
use Inertia\ScrollProp;

final readonly class AgentChoiceProps
{
    public function __construct(
        private CurrentActor $actors,
        private ChatScrollRequest $request,
        private Encrypter $encryption,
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

        if ($token !== null && $after === null) {
            return ScrollReadFailureData::from(['status' => ScrollReadStatus::Expired, 'requestId' => $requestId]);
        }

        return ScrollPageProp::make(new AgentChoicesResolver(
            $this->listing,
            $this->encryption,
            $scope,
            $after,
            $token,
            $requestId,
        ), 'id');
    }

    private function cursor(AgentChoiceScopeData $scope, string|null $token, int $requestId): AgentPageCursorData|null
    {
        if ($token === null) {
            return null;
        }

        try {
            $cursor = $this->encryption->decrypt($token);

            return $cursor instanceof AgentChoiceCursor && $cursor->matches($scope, $requestId)
                ? $cursor->position : null;
        } catch (DecryptException) {
            return null;
        }
    }
}
