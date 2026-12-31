<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Contracts\AccountSkillSource;
use Domain\Integrations\Data\AccountActionData;
use Domain\Integrations\Data\AccountSkillData;
use Domain\Integrations\Data\AccountSkillRowData;
use Domain\Integrations\Data\AccountSkillsData;
use Domain\Integrations\Data\BeforeIntegrationConditionData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Triggers\IntegrationTargetReader;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Contracts\SkillContract;
use Domain\Skills\Contracts\SkillsApi;
use Domain\Skills\Events\SkillEvent;
use Domain\Skills\SkillFilters;
use Domain\Skills\SkillsDomain;
use Illuminate\Support\Arr;
use Override;

/**
 * The skills that are read before an account is used, with the rows of each that hold it.
 */
#[RequiresOptionalDomain(SkillsDomain::class)]
final readonly class SkillReadFirstSource implements AccountSkillSource
{
    /**
     * The most skills the page offers.
     */
    private const int MOST_SKILLS = 200;

    public function __construct(private SkillsApi $skills, private IntegrationTargetReader $targets) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function skillsFor(Actor $viewer, IntegrationAccount $account): Option
    {
        if (! new UserActorType()->includes($viewer) || ! $this->targets->isChoosableBy($viewer, $account->id)) {
            return new None();
        }

        foreach ($this->targets->serviceOf($account->id) as $service) {
            $skills = $this->skills->findMany(SkillFilters::all()->limit(self::MOST_SKILLS))
                ->map(fn (SkillContract $skill): AccountSkillData => self::skillOf($skill, $account->id, $service))
                ->values()
                ->all();

            return new Some(new AccountSkillsData($account->id, $skills, self::actionsOf($service)));
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [SkillEvent::class];
    }

    /**
     * The skill with the rows of it that hold the account.
     */
    private static function skillOf(SkillContract $skill, string $accountId, DescribedService $service): AccountSkillData
    {
        $pairings = [];

        foreach ($skill->triggers as $position => $row) {
            $holds = Arr::get($row, 'key') === BeforeIntegrationConditionData::KEY && Arr::get($row, 'account') === $accountId;

            if ($holds) {
                $pairings[] = new AccountSkillRowData($position, self::wordsOf($service, Option::fromValue(Arr::get($row, 'action'))));
            }
        }

        return new AccountSkillData(
            $skill->id,
            $skill->name,
            route('skills.details', $skill->id, false),
            route('actions.run', [
                'command' => class_basename(UpdateSkillCommand::class),
                'target' => $skill->id,
            ], false),
            $skill->triggerVersion,
            $skill->triggers,
            $pairings,
        );
    }

    /**
     * The words of the action of a row.
     *
     * @param  DescribedService  $service
     * @param  Option<string>  $action  none for every action
     * @return string
     */
    private static function wordsOf(DescribedService $service, Option $action = new None()): string
    {
        if ($action->isEmpty()) {
            return __('integrations.triggers.any_action');
        }

        $key = $action->get();

        $action = array_find(
            $service->definition->actions,
            static fn (IntegrationActionData $offered): bool => $offered->key === $key,
        );

        return $action->label ?? __('core.triggers.unavailable');
    }

    /**
     * Every action, and each one.
     *
     * @param  DescribedService  $service
     * @return list<AccountActionData>
     */
    private static function actionsOf(DescribedService $service): array
    {
        $each = array_map(
            static fn (IntegrationActionData $action): AccountActionData => new AccountActionData(
                $action->label,
                new Some($action->key),
            ),
            $service->definition->actions,
        );

        return [new AccountActionData(__('integrations.triggers.any_action'), new None()), ...$each];
    }
}
