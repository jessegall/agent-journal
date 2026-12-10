<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Domain\Chat\Data\ChatScrollScopeData;

/**
 * @deprecated
 */
final readonly class ChatOccurrence
{
    public function __construct(
        public string $viewer,
        public string $host,
        public string $slot,
        public string $inboxId,
        public string|null $binding,
        public string $key,
        public string|null $record = null,
    ) {}

    public function matches(self $current): bool
    {
        return $this->viewer === $current->viewer
            && $this->host === $current->host
            && $this->slot === $current->slot
            && $this->inboxId === $current->inboxId
            && $this->binding === $current->binding
            && $this->record === $current->record;
    }

    public function descriptor(string $token): ChatScrollScopeData
    {
        return ChatScrollScopeData::from([
            'slot' => $this->slot,
            'inboxId' => $this->inboxId,
            'binding' => $this->binding,
            'record' => $this->record,
            'token' => $token,
            'history' => 'chatHistory_'.$this->key,
            'review' => 'chatReview_'.$this->key,
            'before' => 'chatBefore_'.$this->key,
            'dock' => 'dockCards_'.$this->key,
            'dockAfter' => 'dockAfter_'.$this->key,
        ]);
    }
}
