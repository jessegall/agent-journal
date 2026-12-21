<?php

declare(strict_types=1);

namespace Domain\Skills\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Skills\Marks\LoadedSkillMark;

/**
 * Shows in the chat which skill an agent's driver loaded by itself, such as Claude Code with a tool of its own.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkLoadedSkill
{
    public function __construct(private ChatApi $chat) {}

    /**
     * Writes the line of the skill the call loads; nothing for any other call, one the journal refused or one of a
     * subagent.
     */
    public function handle(HookCalled $call): void
    {
        $isLoaded = ! $call->isSubagentTool && $call->decision->isNot(HookDecision::Deny) && ! $call->wasStopped;

        foreach ($call->loadedSkill->filter(static fn (): bool => $isLoaded) as $name) {
            $this->chat->mark(
                new RunOrigin($call->runId, $call->actorId, $call->subject),
                self::class,
                LoadedSkillMark::KEY,
                $call->hookId,
                LoadedSkillMark::KEY,
                $name,
            );
        }
    }
}
