<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Options\Option;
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
        return $this->accounts->findById($choice->accountId)->map(
            static fn (AccountContract $account): AgentChangeData => new AgentChangeData(
                self::textOf($previous, $choice, $account),
                $state,
                Option::when(self::isOnOtherProgram($previous, $choice), $account->provider->mark(...)),
            ),
        );
    }

    /**
     * Whether the agent moves to another program, such as from Claude to Codex.
     */
    public static function isOnOtherProgram(UsedChoiceData $previous, UsedChoiceData $choice): bool
    {
        return $previous->provider !== $choice->provider;
    }

    /**
     * What changed: another program with its model, or the account, the model and the effort that differ.
     */
    private static function textOf(UsedChoiceData $previous, UsedChoiceData $choice, AccountContract $account): string
    {
        $provider = $account->provider;
        $model = $provider->models()->modelOf($choice->model)->label();
        $effort = $provider->models()->effortOf($choice->effort)->label();

        if (self::isOnOtherProgram($previous, $choice)) {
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
