<?php

declare(strict_types=1);

namespace App\Skills;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Skills\Conditions\Everyone;
use App\Skills\Data\SkillAgentSelection;
use App\Skills\Dtos\ExcludedSkill;
use App\Skills\Dtos\SkillEntry;
use App\Skills\Exceptions\SkillAgentHidden;
use App\Skills\Exceptions\SkillContextUnavailable;
use App\Skills\Repositories\Support\SkillContextReader;
use App\Support\Eloquent\JournalBuilder;

/**
 * Explains who a skill reaches, for the actor of this request: every agent it may see with its answer and safe reason,
 * or one agent's whole selection. It writes nothing.
 */
final readonly class SkillPreview
{
    private const int MOST_AGENTS = 200;

    public function __construct(
        private SkillContextReader $contexts,
        private SkillSelection $selection,
    ) {}

    /**
     * @return array{key: string, audience: string, condition: array<string, mixed>,
     *   agents: array<int, array{agent: string, name: string, outcome: string, reason: string}>}
     */
    public function audience(SkillEntry $skill): array
    {
        $named = AgentResolver::withScope($this->firstByName(...))->many()->resolve();
        $agents = $this->contexts->visible($named);
        $records = $agents->map(fn (Agent $agent) => $this->recordFor($skill, $agent))->values()->all();

        return [
            'key' => $skill->key->key,
            'audience' => $skill->condition instanceof Everyone
                ? 'everyone in the authorized installation scope'
                : 'agents whose condition matches',
            'condition' => $skill->condition->toArray(),
            'agents' => $records,
        ];
    }

    /**
     * The selection of the agent with this id, for an MCP tool that names the agent by id.
     *
     * @param  list<SkillEntry>  $skills
     */
    public function forAgentId(SkillEntry $skill, array $skills, string $agentId): SkillAgentSelection
    {
        $agent = AgentResolver::oneById($agentId)->resolve();

        return $this->forAgent($skill, $skills, $agent);
    }

    /**
     * @param  list<SkillEntry>  $skills  the whole catalogue
     *
     * @throws SkillAgentHidden
     * @throws SkillContextUnavailable
     */
    public function forAgent(SkillEntry $skill, array $skills, Agent $agent): SkillAgentSelection
    {
        $selected = $this->selection->select($skills, $this->contexts->forAgent($agent));

        $reasons = array_map(
            fn (ExcludedSkill $excluded) => [
                'key' => $excluded->key->key,
                'reason' => $excluded->reason,
            ],
            $selected->excluded,
        );

        $excluded = array_column($reasons, 'reason', 'key');

        return SkillAgentSelection::from([
            'key' => $skill->key->key,
            'agent' => $agent->id,
            'isSelected' => in_array($skill->key->key, $selected->selectedKeys(), true),
            'reason' => $excluded[$skill->key->key] ?? 'selected',
            'selection' => $selected->selectedKeys(),
            'digest' => $selected->digest,
        ]);
    }

    /**
     * One visible agent's answer.
     *
     * @return array{agent: string, name: string, outcome: string, reason: string}
     */
    private function recordFor(SkillEntry $skill, Agent $agent): array
    {
        try {
            $evaluation = $skill->condition->evaluate($this->contexts->forAgent($agent));
        } catch (SkillContextUnavailable $unavailable) {
            return [
                'agent' => $agent->id,
                'name' => $agent->name,
                'outcome' => 'unavailable',
                'reason' => $unavailable->getMessage(),
            ];
        }

        return [
            'agent' => $agent->id,
            'name' => $agent->name,
            'outcome' => $evaluation->outcome->value,
            'reason' => $evaluation->reason,
        ];
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     */
    private function firstByName(JournalBuilder $query): void
    {
        $query->byName()->limit(self::MOST_AGENTS);
    }
}
