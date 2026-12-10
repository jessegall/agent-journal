<?php

declare(strict_types=1);

namespace App\Agents\Support;

/** The active inbox and subject the editor and its owner are discussing. 
 * @deprecated
 */
final readonly class EditorInbox
{
    public function __construct(
        public string $inboxId,
        public string $subjectKey,
        public string $bindingId,
        public string $agentId,
        public bool $isStopped,
    ) {}
}
