<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatPinData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ChatPinReader;
use Override;

/**
 * Reads what is pinned at the top of the chat the address names.
 *
 * @implements PageResolver<list<ChatPinData>>
 */
final readonly class ChatPinsDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private ChatPinReader $pins) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        return $this->pins->pinsIn($this->request->recordId());
    }

    /**
     * The records the open chat's pins open.
     *
     * @return list<RecordReference>
     */
    public function pinnedRecords(): array
    {
        return $this->pins->pinnedRecordsIn($this->request->recordId());
    }
}
