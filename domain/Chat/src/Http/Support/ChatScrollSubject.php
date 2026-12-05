<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

final readonly class ChatScrollSubject
{
    public function __construct(
        public string $inboxId,
        public string|null $binding,
    ) {}

    public function identity(): string
    {
        return $this->binding === null ? $this->inboxId : $this->inboxId.':'.$this->binding;
    }
}
