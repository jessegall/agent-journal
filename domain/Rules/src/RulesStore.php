<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resources\RuleResource;
use PhpOption\Option;

/**
 * The reads and writes of the Rules domain.
 */
final readonly class RulesStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The rule with the id, if there is one.
     *
     * @return Option<Rule>
     */
    public function find(string $id): Option
    {
        return Rule::findById($id);
    }

    /**
     * Returns the rule with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Rule
    {
        return Rule::query()->withId($id)->firstOrFail();
    }

    /**
     * Every rule, newest number first, for a list page to page.
     *
     * @return ListQuery<Rule>
     */
    public function listQuery(): ListQuery
    {
        return new ListQuery(Rule::query()->newestNumberFirst());
    }

    /**
     * Every rule that holds, oldest first.
     *
     * @return list<Rule>
     */
    public function activeRules(): array
    {
        $rules = Rule::query()->activeOldestFirst()->get();

        return array_values($rules->all());
    }

    // ----------[ Writes ]----------

    /**
     * Creates a rule for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateRuleData $data): RuleResource
    {
        return $this->commands->dispatch(new CreateRuleCommand($actor->getKey(), $data));
    }

    /**
     * Updates the rule and gives back its resource.
     */
    public function update(Actor $actor, string $ruleId, UpdateRuleData $data): RuleResource
    {
        return $this->commands->dispatch(new UpdateRuleCommand(
            $actor->getKey(),
            $ruleId,
            $data,
        ));
    }

    /**
     * Deletes the rule.
     */
    public function delete(Actor $actor, string $ruleId): void
    {
        $this->commands->dispatch(new DeleteRuleCommand($actor->getKey(), $ruleId));
    }
}
