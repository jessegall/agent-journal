<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\StartedAgentsBadgeReader;
use Override;

/**
 * Counts the child agents of the chat that start, work or wait, and reads whether one of them waits for the user.
 *
 * @implements PageResolver<ChildCardBadgeData>
 */
final readonly class StartedAgentsBadgeResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private StartedAgentsBadgeReader $badges) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChildCardBadgeData
    {
        return $this->badges->badgeOf($this->request->runSubject());
    }
}
