<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

/**
 * @deprecated
 */
final readonly class ChatScrollSubject
{
    public function __construct(
        public string $inboxId,
        public string|null $binding = null,
    ) {}

    public function identity(): string
    {
        if ($this->binding === null) {
            return $this->inboxId;
        }

        return $this->inboxId.':'.$this->binding;
    }
}
