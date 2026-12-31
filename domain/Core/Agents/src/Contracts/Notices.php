<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Support\NoticeMaker;
use Illuminate\Container\Attributes\Bind;

/**
 * Makes the notices other domains hand to an agent.
 */
#[Bind(NoticeMaker::class)]
interface Notices
{
    /**
     * A notice for the agent in one of its inboxes.
     */
    public function text(string $agentActorId, string $inboxId, string $text): TextNotice;

    /**
     * A notice for the agent about a journal record.
     */
    public function about(string $agentActorId, RecordReference $record, string $line): RecordNotice;
}
