<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Contracts\LiveSubject;
use App\Http\Pages\PageDataResolver;
use Domain\Chat\Data\TurnThinkingData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Resolvers\ChatResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The thinking of the turns that answer in the chat the page shows, read again when one of them thinks on. Only the
 * owner sees it: no other viewer is proven to see everything an agent's context may hold.
 *
 * @extends PageDataResolver<list<TurnThinkingData>>
 */
#[Scoped]
final class ThinkingDataResolver extends PageDataResolver implements LiveSubject
{
    public function __construct(
        private readonly ChatRequest $request,
        private readonly CurrentActor $actors,
    ) {}

    /**
     * @return list<TurnThinkingData>
     */
    protected function resolveValue(): array
    {
        $inbox = $this->request->selectedInbox();
        $isShown = $inbox->isDefined() && $this->actors->authority()->isOwner();

        if (! $isShown) {
            return [];
        }

        $chat = ChatResolver::one($inbox->get())->resolve()->load('thinkingTurns.session');

        $turns = $chat->thinkingTurns->map->asResource()->all();
        $thinking = array_map(TurnThinkingData::ofTurn(...), $turns);

        return array_values($thinking);
    }

    public function liveSubject(): string|null
    {
        $inbox = $this->request->selectedInbox();

        return $inbox->isDefined() ? $inbox->get() : null;
    }
}
