<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Some;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatSwitcherData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ChatChoiceReader;
use Override;

/**
 * Reads the list of chats that opens from the open chat's tab, when it opens or when the viewer types in it.
 *
 * @implements PageResolver<ChatSwitcherData>
 */
final readonly class ChatSwitcherResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private ChatChoiceReader $choices) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatSwitcherData
    {
        return $this->choices->choices($this->request->findWords(), new Some($this->request->recordId()));
    }
}
