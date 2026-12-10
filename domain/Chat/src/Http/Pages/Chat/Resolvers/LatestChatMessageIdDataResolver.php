<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Deprecated\Http\Contracts\LiveSubject;
use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Resolvers\ChatResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The id of the shown chat's entry that appeared or changed last, read again on each change to the chat's messages and
 * on nothing else; none when no chat is shown or it has no entry yet.
 *
 * @extends PageDataResolver<string|null>
 */
#[Scoped]
final class LatestChatMessageIdDataResolver extends PageDataResolver implements LiveSubject
{
    public function __construct(private readonly ChatRequest $request) {}

    protected function resolveValue(): string|null
    {
        $inbox = $this->request->selectedInbox();

        if ($inbox->isEmpty()) {
            return null;
        }

        $chat = ChatResolver::one($inbox->get())->resolve()->load('latestChatMessage');

        return $chat->latestChatMessage?->id;
    }

    public function liveSubject(): string|null
    {
        return $this->request->selectedInbox()->getOrElse(null);
    }
}
