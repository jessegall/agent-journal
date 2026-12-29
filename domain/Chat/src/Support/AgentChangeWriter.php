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

        return $this->accounts->findById($choice->accountId)->map(
            static fn (AccountContract $account): AgentChangeData => new AgentChangeData(
                self::textOf($previous, $choice, $account, $usedUp),
                $state,
                Option::when(self::isOnOtherProgram($previous, $choice), $account->provider->mark(...)),
            ),
        );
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
                static fn (UsageLimitData $limit): bool => $limit->isUsedUp() && ! $limit->isOver(),
            ),
        );

        $latest = $resets === [] ? null : max($resets);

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
        $model = $provider->models()->modelOf($choice->model)->label();
        $effort = $provider->models()->effortOf($choice->effort)->label();

        if (self::isOnOtherProgram($previous, $choice)) {
            foreach ($usedUp as $until) {
                $left = __('chat.agent_change.no_usage_left', [
                    'provider' => self::labelOf($previous->provider),
                    'until' => $until->setTimezone(config('app.timezone'))->format('j M H:i'),
                ]);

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
}
