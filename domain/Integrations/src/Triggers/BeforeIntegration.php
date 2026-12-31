<?php

declare(strict_types=1);

namespace Domain\Integrations\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Contracts\TargetedTrigger;
use App\Engine\Triggers\Data\TriggerChipData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerTarget;
use App\Enums\Icon;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Data\BeforeIntegrationConditionData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Events\IntegrationAccountDeleted;
use Domain\Integrations\Events\IntegrationAccountRenewed;
use Domain\Integrations\Events\IntegrationAccountUpdated;
use Domain\Integrations\Models\DescribedService;
use Override;

/**
 * An action of a connected account is about to be called.
 */
#[StaleAfter(IntegrationAccountUpdated::class, IntegrationAccountRenewed::class, IntegrationAccountDeleted::class)]
#[TriggeredOn(
    BeforeIntegrationConditionData::KEY,
    HookType::ToolRequested,
    'integrations.triggers.before_integration',
    Icon::Connections,
    BeforeIntegrationConditionData::class,
    'core.triggers.groups.work',
)]
final readonly class BeforeIntegration implements BeforeTool, TargetedTrigger
{
    public function __construct(private IntegrationTargetReader $targets) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(TriggerConditionData $condition, string $reason): array
    {
        if (! $condition instanceof BeforeIntegrationConditionData) {
            return [];
        }

        $call = ToolConditionData::ofJournalTools([OfferedActionReader::TOOL]);
        $prefix = "{$condition->account}/";

        $held = $condition->action
            ->map(static fn (string $key): ToolConditionData => $call->withInputBetween('action', $prefix, "/{$key}"))
            ->getOrCall(static fn (): ToolConditionData => $call->withInputBeginning('action', $prefix));

        return [ToolRuleData::deny($held, $reason)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function targetOf(TriggerConditionData $condition): Option
    {
        $chosen = $condition instanceof BeforeIntegrationConditionData ? $condition : null;

        return Option::fromValue($chosen)->flatMap($this->targetOfAccount(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isChoosableBy(Actor $actor, TriggerConditionData $condition): bool
    {
        return $condition instanceof BeforeIntegrationConditionData
            && $this->targets->isChoosableBy($actor, $condition->account)
            && $this->targetOf($condition)->isDefined();
    }

    /**
     * The target of the condition; none when its account is gone or no longer signed in, or no longer has the action.
     *
     * @param  BeforeIntegrationConditionData  $condition
     * @return Option<TriggerTarget>
     */
    private function targetOfAccount(BeforeIntegrationConditionData $condition): Option
    {
        return $this->targets->serviceOf($condition->account)
            ->flatMap(fn (DescribedService $service): Option => $this->targetIn($service, $condition->action));
    }

    /**
     * The target in the service of the account.
     *
     * @param  DescribedService  $service
     * @param  Option<string>  $action
     * @return Option<TriggerTarget>
     */
    private function targetIn(DescribedService $service, Option $action = new None()): Option
    {
        $text = self::nameOf($service);

        if ($action->isEmpty()) {
            $moment = self::accountPrompt($service);

            return new Some(new TriggerTarget([new TriggerChipData($text)], $moment));
        }

        $key = $action->get();

        $found = array_find(
            $service->definition->actions,
            static fn (IntegrationActionData $offered): bool => $offered->key === $key,
        );

        return Option::fromValue($found)->map(static fn (IntegrationActionData $offered): TriggerTarget => new TriggerTarget(
            [new TriggerChipData($text), new TriggerChipData($offered->label)],
            self::actionPrompt($service, $offered),
        ));
    }

    /**
     * The service of the account with the login or name that sets it apart.
     */
    private static function nameOf(DescribedService $service): string
    {
        return IntegrationTargetReader::nameOf($service->account);
    }

    /**
     * When a condition about every action of the account holds.
     */
    private static function accountPrompt(DescribedService $service): string
    {
        return __('integrations.prompts.before_integration', ['service' => $service->account->service_name]);
    }

    /**
     * When a condition about one action of the account holds.
     */
    private static function actionPrompt(DescribedService $service, IntegrationActionData $offered): string
    {
        return __('integrations.prompts.before_action', [
            'service' => $service->account->service_name,
            'action' => $offered->label,
        ]);
    }
}
