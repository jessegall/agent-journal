<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Http\Requests\ChatRequest;
use Inertia\Support\Header;
use Override;

/**
 * The newest entries of the chat the address names, read as something happens in it. A visit of the page sends none, as it
 * brings a page of the chat already.
 *
 * @implements PageResolver<ChatEntryListData|null>
 */
final readonly class NewestChatEntriesDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private ChatEntryPager $pager,
        private ChatEntryReader $reader,
    ) {}

    /**
     * The newest entries as the viewer sees them, the oldest first; null on a visit.
     */
    #[Override]
    public function resolve(): ChatEntryListData|null
    {
        $isReadAgain = $this->request->hasHeader(Header::PARTIAL_ONLY);

        if (! $isReadAgain) {
            return null;
        }

        $inbox = $this->request->record();

        return $this->reader->listOf($inbox, $this->pager->newest($inbox));
    }
}
