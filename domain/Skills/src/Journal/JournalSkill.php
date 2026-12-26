<?php

declare(strict_types=1);

namespace Domain\Skills\Journal;

use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\StateBuilder;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\JournalTeacher;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\States\ReadSkillsState;
use Override;

/**
 * The skill that teaches an agent to work with the journal. Its text is made of what each domain says about itself, for
 * the agent that reads it.
 */
final readonly class JournalSkill implements JournalTeacher
{
    /**
     * The folder of the skill among those the journal ships.
     */
    public const string KEY = 'journal';

    public function __construct(
        private PublishedTextReader $published,
        private AgentsApi $agents,
        private StateBuilder $states,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readAgain(string $actorId): array
    {
        $ids = Skill::query()->shippedAs(self::KEY)->pluck('id')->all();

        return [
            new ContextLine(__('skills.prompts.journal_changed', ['skill' => implode(', ', $ids)])),
            $this->states->build(ReadSkillsState::class, ['unreadIds' => $ids], $actorId),
        ];
    }

    /**
     * The text the agent reads in place of the skill's own; none for any other skill.
     *
     * @param  SkillResource  $skill
     * @param  string  $actorId
     * @return Option<string>
     */
    public function textFor(SkillResource $skill, string $actorId): Option
    {
        return $skill->shippedKey->select(self::KEY)->flatMap(fn (): Option => $this->published->textOf($actorId));
    }

    /**
     * Whether the agent has to open the skill to know its text: one in a container has it in its own instructions file.
     */
    public function isRequiredOf(string $actorId): bool
    {
        return $this->agents->findFirst(AgentFilters::forActors($actorId))
            ->filter(static fn (AgentContract $agent): bool => $agent->worksInAgentContainer)
            ->isEmpty();
    }
}
