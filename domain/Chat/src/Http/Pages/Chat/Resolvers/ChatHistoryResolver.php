<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Http\Contracts\ScrollPages;
use App\Http\Enums\ScrollReadStatus;
use App\Http\Pages\Resolver;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Http\Support\ChatHistoryPosition;
use Domain\Chat\Http\Support\ChatWindowReader;
use Inertia\ScrollMetadata;

/**
 * @extends Resolver<ChatItemsPageData>
 * @implements ScrollPages<ChatItemsPageData>
 */
final class ChatHistoryResolver extends Resolver implements ScrollPages
{
    public function __construct(
        private readonly ChatWindowReader $reader,
        private readonly string $inboxId,
        private readonly string|null $token,
        private readonly ChatHistoryPosition|null $position,
        private readonly string $pageName,
        private readonly string $scope,
        private readonly int $requestId,
        private readonly string|null $anchor = null,
    ) {}

    public function resolve(): ChatItemsPageData
    {
        $page = $this->read();

        return ChatItemsPageData::from([
            'entries' => $page->entries,
            'hasOlder' => $page->hasOlder,
            'hasNewer' => $page->hasNewer,
            'status' => ScrollReadStatus::Ready,
            'scope' => $this->scope,
            'requestId' => $this->requestId,
        ]);
    }

    private function read(): ChatItemsPageData
    {
        if ($this->anchor !== null) {
            return $this->reader->entriesAround($this->inboxId, $this->anchor);
        }

        if ($this->position?->isLater === true) {
            return $this->reader->entriesAfter($this->inboxId, $this->position->entryId);
        }

        return $this->reader->entriesBefore($this->inboxId, $this->position?->entryId);
    }

    public function itemsField(): string
    {
        return 'entries';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $first = $page->entries[0] ?? null;
        $last = $page->entries[array_key_last($page->entries)] ?? null;
        $latest = $last?->id ?? $this->position?->entryId;

        return new ScrollMetadata(
            pageName: $this->pageName,
            previousPage: $page->hasOlder && $first !== null ? ChatHistoryPosition::earlier($first->id) : null,
            nextPage: $latest === null ? null : ChatHistoryPosition::later($latest),
            currentPage: $this->token ?? 1,
        );
    }
}
