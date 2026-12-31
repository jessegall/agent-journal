<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\Notices;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Agents\Dto\TextNotice;
use Override;

/**
 * Makes notices for agents.
 */
final readonly class NoticeMaker implements Notices
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(string $agentActorId, string $inboxId, string $text): TextNotice
    {
        return TextNotice::of($agentActorId, $inboxId, $text);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function about(string $agentActorId, RecordReference $record, string $line): RecordNotice
    {
        return new RecordNotice($agentActorId, $record, $line);
    }
}
