<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatSwitcherData;
use Domain\Chat\Http\Requests\ChatWindowsRequest;
use Domain\Chat\Support\ChatChoiceReader;
use Override;

/**
 * Reads the chats to open one from over any page, when the list opens or when the viewer types in it.
 *
 * @implements PageResolver<ChatSwitcherData>
 */
final readonly class ChatChoicesResolver implements PageResolver
{
    public function __construct(private ChatWindowsRequest $request, private ChatChoiceReader $choices) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatSwitcherData
    {
        return $this->choices->choices($this->request->findWords());
    }
}
