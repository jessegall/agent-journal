<?php

declare(strict_types=1);

namespace App\Skills;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\VisibleAgentsResolver;
use App\Resolvers\Skills\SkillRecipientResolver;
use App\Skills\Conditions\EveryoneSkillCondition;
use App\Skills\Data\SkillAgentSelection;
use App\Skills\Data\SkillRecipient;
use App\Skills\Dtos\ExcludedSkill;
use App\Skills\Dtos\SkillEntry;
use App\Skills\Exceptions\SkillAgentHidden;
use App\Skills\Exceptions\SkillRecipientUnavailable;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Support\Collection;

/**
 * Explains who a skill reaches, for the actor of this request: every agent it may see with its answer and safe reason,
 * or one agent's whole selection. It writes nothing.
 */
final readonly class SkillPreview
{
    private const int MOST_AGENTS = 200;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentResolver $agent,

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private SelectedSkillList $selection,

    ) {}

    /**
     * @return array{key: string, audience: string, condition: array<string, mixed>,
     *   agents: array<int, array{agent: string, name: string, outcome: string, reason: string}>}
     */
    public function audience(SkillEntry $skill): array
    {
        $named = $this->agent->withScope($this->firstByName(...))->many()->resolve();
        $agents = VisibleAgentsResolver::forAgents($named)->resolve();
        $records = $agents->map(fn (Agent $agent) => $this->recordFor($skill, $agent))->values()->all();

        return [
            'key' => $skill->key->key,
            'audience' => $skill->condition instanceof EveryoneSkillCondition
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
        $agent = AgentResolver::one($agentId)->resolve();

        return $this->forAgent($skill, $skills, $agent);
    }

    /**
     * @param  list<SkillEntry>  $skills  the whole catalogue
     *
     * @throws SkillAgentHidden
     * @throws SkillRecipientUnavailable
     */
    public function forAgent(SkillEntry $skill, array $skills, Agent $agent): SkillAgentSelection
    {
        $selected = $this->selection->select($skills, $this->recipientOf($agent));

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
     * The skill recipient of the agent's latest session; an agent the actor may not see, or one never started, is refused.
     *
     * @throws SkillAgentHidden
     * @throws SkillRecipientUnavailable
     */
    private function recipientOf(Agent $agent): SkillRecipient
    {
        $visible = VisibleAgentsResolver::forAgents(new Collection([$agent]))->resolve();

        if ($visible->isEmpty()) {
            throw SkillAgentHidden::for();
        }

        $agentId = $agent->id;

        $session = $this->session->withScope(fn (JournalBuilder $query) => $this->latestOf($query, $agentId))
            ->resolveOrThrow(SkillRecipientUnavailable::neverStarted($agentId));

        return SkillRecipientResolver::forSession($session)->resolve();
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private function latestOf(JournalBuilder $query, string $agentId): void
    {
        $query->ofAgents([$agentId])->newestFirst();
    }

    /**
     * One visible agent's answer.
     *
     * @return array{agent: string, name: string, outcome: string, reason: string}
     */
    private function recordFor(SkillEntry $skill, Agent $agent): array
    {
        try {
            $evaluation = $skill->condition->evaluate($this->recipientOf($agent));
        } catch (SkillRecipientUnavailable $unavailable) {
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
