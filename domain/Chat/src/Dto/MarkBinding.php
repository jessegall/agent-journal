<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

/**
 * What the sealed content of a chat mark is bound to: the domain, action and version that wrote it, the occurrence,
 * the actor, the run and the chat. Content opens only for a mark with exactly this binding.
 */
final readonly class MarkBinding
{
    public function __construct(
        public string $owner,
        public string $key,
        public int $version,
        public string $occurrence,
        public string $actorId,
        public string $runId,
        public string $inboxId,
    ) {}

    /**
     * The binding as the list of texts the sealed content carries.
     *
     * @return list<string>
     */
    public function toList(): array
    {
        return [
            $this->owner,
            $this->key,
            (string) $this->version,
            $this->occurrence,
            $this->actorId,
            $this->runId,
            $this->inboxId,
        ];
    }
}
