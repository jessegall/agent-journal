<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Enums\AgentChangeState;
use Domain\Core\Agents\Data\UsedChoiceData;

/**
 * Puts a change of an agent's account, model or effort in the words of its menu.
 */
final readonly class AgentChangeWriter
{
    /**
     * What stands between the words.
     */
    private const string SEPARATOR = ' · ';

    public function __construct(private AccountsApi $accounts) {}

    /**
     * The change in the state, the largest one first; none when the account is gone.
     *
     * @param  UsedChoiceData  $previous
     * @param  UsedChoiceData  $choice
     * @param  AgentChangeState  $state
     * @return Option<AgentChangeData>
     */
    public function changeOf(UsedChoiceData $previous, UsedChoiceData $choice, AgentChangeState $state): Option
    {
        $usedUp = $this->accounts->findById($previous->accountId)->flatMap(self::usedUpUntil(...));

        return $this->accounts->findById($choice->accountId)
            ->map(self::changeTo(?, $previous, $choice, $state, $usedUp));
    }

    /**
     * That what a turn ran on is busy, and what it goes on with; none when the next account is gone.
     *
     * @param  UsedChoiceData  $busy
     * @param  UsedChoiceData  $next
     * @return Option<AgentChangeData>
     */
    public function busyTurnOf(UsedChoiceData $busy, UsedChoiceData $next): Option
    {
        $busyModels = app(AccountProviderRegistry::class)->of($busy->provider)->models();

        $words = $busy->isSameAs($next) ? 'chat.agent_change.busy_again' : 'chat.agent_change.busy';

        return $this->accounts->findById($next->accountId)->map(
            static fn (AccountContract $account): AgentChangeData => new AgentChangeData(
                __($words, [
                    'model' => $busyModels->labelOf($busy->model),
                    'next' => self::nextNameOf($account, $busy, $next),
                ]),
                AgentChangeState::Ready,
                Option::when(self::isOnOtherProgram($busy, $next), $account->provider->mark(...)),
            ),
        );
    }

    /**
     * What a turn goes on with: the model, or the account when the model stays the same.
     */
    private static function nextNameOf(AccountContract $account, UsedChoiceData $busy, UsedChoiceData $next): string
    {
        if ($busy->isOnSameModelAs($next)) {
            return $account->label;
        }

        return $account->provider->models()->labelOf($next->model);
    }

    /**
     * What the program of the key is shown as.
     */
    private static function labelOf(string $provider): string
    {
        return app(AccountProviderRegistry::class)->of($provider)->mark()->label;
    }

    /**
     * Whether the agent moves to another program, such as from Claude to Codex.
     */
    public static function isOnOtherProgram(UsedChoiceData $previous, UsedChoiceData $choice): bool
    {
        return $previous->provider !== $choice->provider;
    }

    /**
     * When the used-up limits of the account all started again; none for an account with usage left.
     *
     * @param  AccountContract  $account
     * @return Option<CarbonImmutable>
     */
    private static function usedUpUntil(AccountContract $account): Option
    {
        $resets = array_map(
            static fn (UsageLimitData $limit): CarbonImmutable => $limit->resetsAt,
            array_filter(
                $account->usageLimits,
                static fn (UsageLimitData $limit): bool => $limit->stillBlocks(),
            ),
        );

        $latest = self::latestOf($resets);

        return Option::fromValue($latest);
    }

    /**
     * What changed: another program with why or with its model, or the account, the model and the effort that differ.
     *
     * @param  UsedChoiceData  $previous
     * @param  UsedChoiceData  $choice
     * @param  AccountContract  $account
     * @param  Option<CarbonImmutable>  $usedUp  when the account before has usage again, while it has none
     * @return string
     */
    private static function textOf(
        UsedChoiceData $previous,
        UsedChoiceData $choice,
        AccountContract $account,
        Option $usedUp = new None(),
    ): string {
        $provider = $account->provider;
        $model = $provider->models()->labelOf($choice->model);
        $effort = $provider->models()->effortLabelOf($choice->effort);

        if (self::isOnOtherProgram($previous, $choice)) {
            if ($usedUp->isDefined()) {
                $left = __('chat.agent_change.no_usage_left', ['provider' => self::labelOf($previous->provider)]);

                return implode(self::SEPARATOR, [$provider->mark()->label, $left]);
            }

            return implode(self::SEPARATOR, [$provider->mark()->label, $model]);
        }

        $isOtherAccount = $previous->accountId !== $choice->accountId;
        $isOtherModel = $previous->model !== $choice->model;
        $isOtherEffort = $previous->effort !== $choice->effort;

        $subject = match (true) {
            $isOtherAccount => __('chat.agent_change.account'),
            $isOtherModel => __('chat.agent_change.model'),
            default => __('chat.agent_change.effort'),
        };

        $words = [$subject];

        if ($isOtherAccount) {
            $words[] = $account->label;
        }

        if ($isOtherModel) {
            $words[] = $model;
        }

        if ($isOtherEffort) {
            $words[] = $effort;
        }

        return implode(self::SEPARATOR, $words);
    }

    /**
     * The latest of the resets, when there is one.
     *
     * @param  array<array-key, CarbonImmutable>  $resets
     * @return mixed
     */
    private static function latestOf(array $resets): mixed
    {
        if ($resets === []) {
            return null;
        }

        return max($resets);
    }

    /**
     * The change to the account of the choice.
     *
     * @param  AccountContract  $account
     * @param  UsedChoiceData  $previous
     * @param  UsedChoiceData  $choice
     * @param  AgentChangeState  $state
     * @param  Option<CarbonImmutable>  $usedUp
     * @return AgentChangeData
     */
    private static function changeTo(
        AccountContract $account,
        UsedChoiceData $previous,
        UsedChoiceData $choice,
        AgentChangeState $state,
        Option $usedUp = new None(),
    ): AgentChangeData {
        $isOnOtherProgram = self::isOnOtherProgram($previous, $choice);

        $usedUpUntil = $isOnOtherProgram ? $usedUp : new None();

        return new AgentChangeData(
            self::textOf($previous, $choice, $account, $usedUp),
            $state,
            Option::when($isOnOtherProgram, $account->provider->mark(...)),
            usedUpUntil: $usedUpUntil,
        );
    }
}
