<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Enums\ScrollReadStatus;
use Domain\Chat\Http\Support\ChatHistoryPosition;
use Domain\Chat\Http\Support\ChatWindowReader;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * @extends PageDataResolver<ChatItemsPageData>
 *
 * @implements ScrollPageResolver<ChatItemsPageData>
 */
#[Scoped]
final class ChatHistoryResolver extends PageDataResolver implements ScrollPageResolver
{
    private function __construct(
        private readonly ChatWindowReader $reader,
        private readonly string $inboxId,
        private readonly string|null $token,
        private readonly ChatHistoryPosition|null $position,
        private readonly string $pageName,
        private readonly string $scope,
        private readonly int $requestId,
        private readonly string|null $anchor,
    ) {}

    public static function forInbox(
        string $inboxId,
        string|null $token,
        ChatHistoryPosition|null $position,
        string $pageName,
        string $scope,
        int $requestId,
        string|null $anchor = null,
    ): self {
        return self::construct(
            inboxId: $inboxId,
            token: $token,
            position: $position,
            pageName: $pageName,
            scope: $scope,
            requestId: $requestId,
            anchor: $anchor,
        );
    }

    protected function resolveValue(): ChatItemsPageData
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
        $earlier = $this->earlierPage($page);
        $later = $this->laterPage($page);

        return new ScrollMetadata($this->pageName, $earlier, $later, $this->token ?? 1);
    }

    private function earlierPage(ChatItemsPageData $page): string|null
    {
        $first = $page->entries[0] ?? null;

        if (! $page->hasOlder || $first === null) {
            return null;
        }

        return ChatHistoryPosition::earlier($first->id);
    }

    private function laterPage(ChatItemsPageData $page): string|null
    {
        $lastKey = array_key_last($page->entries);
        $latest = $lastKey === null ? $this->position?->entryId : $page->entries[$lastKey]->id;

        if ($latest === null) {
            return null;
        }

        return ChatHistoryPosition::later($latest);
    }
}
