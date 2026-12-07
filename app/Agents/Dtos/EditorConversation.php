<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

/** The active inbox and subject the editor and its owner are discussing. */
final readonly class EditorConversation
{
    public function __construct(
        public string $inboxId,
        public string $subjectKey,
        public string $placementId,
        public string $agentId,
        public bool $isStopped,
    ) {}
}
