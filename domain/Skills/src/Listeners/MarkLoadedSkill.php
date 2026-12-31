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
use Domain\Skills\Models\Skill;
use Domain\Skills\Support\ReadReasonReader;

/**
 * Shows in the chat which skill an agent's driver loaded by itself, such as Claude Code with a tool of its own.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkLoadedSkill
{
    public function __construct(private ChatApi $chat, private ReadReasonReader $reasons) {}

    /**
     * Writes the line of the skill the call loads; nothing for any other call or one the journal refused.
     */
    public function handle(HookCalled $call): void
    {
        $isLoaded = $call->decision->isNot(HookDecision::Deny) && ! $call->wasStopped;

        foreach ($call->loadedSkill->filter(static fn (): bool => $isLoaded) as $name) {
            $this->chat->mark(
                new RunOrigin($call->runId, $call->actorId, $call->subject),
                self::class,
                LoadedSkillMark::KEY,
                $call->hookId,
                LoadedSkillMark::KEY,
                $this->shownName($call->actorId, $name),
            );
        }
    }

    /**
     * The name of the loaded skill, with why the agent was asked for it.
     */
    private function shownName(string $actorId, string $folder): string
    {
        foreach (Skill::offeredQuery()->inFolders([$folder])->pluck('id') as $skillId) {
            foreach ($this->reasons->reasonOf($actorId, $skillId) as $reason) {
                return "{$folder} · {$reason}";
            }
        }

        return $folder;
    }
}
