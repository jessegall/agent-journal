<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resources\RuleResource;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the Rules domain.
 */
final readonly class RulesApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The rule with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<RuleResource>
     */
    public function find(string $id): Option
    {
        return Rule::findById($id)->map(static fn (Rule $rule): RuleResource => $rule->asResource());
    }

    /**
     * Returns the rule with the id, and fails when there is none.
     */
    public function findOrFail(string $id): RuleResource
    {
        return Rule::query()->findOrFail($id)->asResource();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a rule for the actor and gives back its resource.
     */
    public function create(string $text): RuleResource
    {
        $data = CreateRuleData::from(['text' => $text]);

        return $this->commands->dispatch(new CreateRuleCommand($data));
    }

    /**
     * Updates the rule and gives back its resource.
     */
    public function update(
        string $ruleId,
        string|Optional $text = new Optional(),
        RuleStatus|Optional $status = new Optional(),
    ): RuleResource {
        $data = UpdateRuleData::from([
            'text' => $text,
            'status' => $status,
        ]);

        return $this->commands->dispatch(new UpdateRuleCommand($ruleId, $data));
    }

    /**
     * Deletes the rule.
     */
    public function delete(string $ruleId): void
    {
        $this->commands->dispatch(new DeleteRuleCommand($ruleId));
    }
}
