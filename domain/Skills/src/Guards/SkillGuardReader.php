<?php

declare(strict_types=1);

namespace Domain\Skills\Guards;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Data\SharedRefusalData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\Triggers\BeforeFileWrite;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Contracts\NamesMoment;
use App\Engine\Triggers\Contracts\TargetedTrigger;
use App\Engine\Triggers\Data\BeforeFileWriteConditionData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerTarget;
use App\Engine\Triggers\TriggerConditionFactory;
use App\Engine\Triggers\TriggerRegistry;
use Domain\Skills\Dto\SkillGuard;
use Domain\Skills\Words\SkillTriggerIndex;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the tool rules of each skill that has to be read before a tool.
 */
#[Scoped]
final readonly class SkillGuardReader
{
    /**
     * What stands before the id of a skill in the key of its rules.
     */
    private const string KEY_PREFIX = 'reading/';

    public function __construct(
        private SkillTriggerIndex $index,
        private TriggerRegistry $triggers,
        private TriggerConditionFactory $conditions,
        private BeforeFileWrite $fileWrite,
    ) {}

    /**
     * The guards of the skills the agent did not read. Each refusal also names the skills it still has to read.
     *
     * @param  string  $actorId
     * @param  list<string>  $readIds
     * @param  list<string>  $pendingIds
     * @return list<SkillGuard>
     */
    public function guardsFor(string $actorId, array $readIds, array $pendingIds): array
    {
        $unread = array_diff_key($this->index->guardedFor($actorId), array_flip($readIds));
        $guards = [];

        foreach ($unread as $skillId => $guarded) {
            $items = array_values(array_unique([(string) $skillId, ...$pendingIds]));
            $rules = $this->rulesOf($guarded, self::KEY_PREFIX.$skillId, $items);

            $guards[] = new SkillGuard((string) $skillId, $rules);
        }

        return $guards;
    }

    /**
     * The ids of the skills the keys of shown refusals name.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    public function skillIdsOf(array $keys): array
    {
        $ours = array_filter($keys, static fn (string $key): bool => str_starts_with($key, self::KEY_PREFIX));

        return array_values(array_map(static fn (string $key): string => substr($key, strlen(self::KEY_PREFIX)), $ours));
    }

    /**
     * The rules of one skill: one for all its tools of the journal, one for all its endings, and one for each other
     * condition.
     *
     * @param  array{tools: list<string>, endings: list<string>, rows: list<array<string, mixed>>}  $guarded
     * @param  string  $key
     * @param  list<string>  $items
     * @return list<ToolRuleData>
     */
    private function rulesOf(array $guarded, string $key, array $items): array
    {
        $beforeTool = self::beforeToolPrompt();
        $rules = self::held(ToolRuleData::denyJournalTools($guarded['tools'], $beforeTool), $key, $items, $beforeTool);

        if ($guarded['endings'] !== []) {
            $writing = new BeforeFileWriteConditionData(array_values(array_unique($guarded['endings'])));
            $moment = $writing->momentPrompt();
            $held = self::held($this->fileWrite->rules($writing, $moment), $key, $items, $moment);

            array_push($rules, ...$held);
        }

        foreach ($guarded['rows'] as $row) {
            array_push($rules, ...$this->rulesOfRow($this->conditions->saved($row), $key, $items));
        }

        return $rules;
    }

    /**
     * The rules of one saved condition; none when no running domain holds a tool back for it, or what it points at is
     * gone.
     *
     * @param  TriggerConditionData  $condition
     * @param  string  $key
     * @param  list<string>  $items
     * @return list<ToolRuleData>
     */
    private function rulesOfRow(TriggerConditionData $condition, string $key, array $items): array
    {
        foreach ($this->triggers->find($condition->key) as $trigger) {
            if (! $trigger instanceof BeforeTool) {
                return [];
            }

            foreach ($this->momentOf($trigger, $condition) as $moment) {
                return self::held($trigger->rules($condition, $moment), $key, $items, $moment);
            }
        }

        return [];
    }

    /**
     * When the condition holds, in the words an agent reads; none when it has no such words.
     *
     * @param  BeforeTool  $trigger
     * @param  TriggerConditionData  $condition
     * @return Option<string>
     */
    private function momentOf(BeforeTool $trigger, TriggerConditionData $condition): Option
    {
        if ($trigger instanceof TargetedTrigger) {
            return $trigger->targetOf($condition)->map(static fn (TriggerTarget $target): string => $target->moment);
        }

        if ($condition instanceof NamesMoment) {
            return new Some($condition->momentPrompt());
        }

        return new None();
    }

    /**
     * The rules, each refusing until the skills are read.
     *
     * @param  list<ToolRuleData>  $rules
     * @param  string  $key
     * @param  list<string>  $items
     * @param  string  $moment
     * @return list<ToolRuleData>
     */
    private static function held(array $rules, string $key, array $items, string $moment): array
    {
        $shared = new SharedRefusalData(self::readingRefusal(), $items, [$moment]);

        return array_map(static fn (ToolRuleData $rule): ToolRuleData => $rule->heldUntil($key, $shared), $rules);
    }

    /**
     * When a rule about tools of the journal holds, with the name of the tool left to fill in.
     */
    private static function beforeToolPrompt(): string
    {
        return __('core.prompts.before_tool', ['tool' => ToolRuleData::TOOL_NAME]);
    }

    /**
     * The refusal that names every skill to read first.
     */
    private static function readingRefusal(): string
    {
        return __('skills.prompts.read_together');
    }
}
