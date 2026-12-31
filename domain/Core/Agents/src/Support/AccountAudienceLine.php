<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Models\Account;

/**
 * Who may use an account, in a few words for its card.
 */
final readonly class AccountAudienceLine
{
    /**
     * Everyone, the viewer alone or how many users may; a viewer it was shared with reads by whom.
     *
     * @param  Account  $account
     * @param  Actor  $viewer
     * @param  array<string, string>  $userNames
     * @return string
     */
    public static function of(Account $account, Actor $viewer, array $userNames): string
    {
        if ($account->isLocal() && $account->isOwnedBy($viewer)) {
            return __('agents.account.audience.you');
        }

        if ($account->is_for_everyone) {
            return __('agents.account.audience.everyone');
        }

        if (! $account->isOwnedBy($viewer)) {
            return __('agents.account.audience.shared_by', ['name' => $userNames[$account->owner_actor_id] ?? '']);
        }

        $others = count(array_intersect_key($userNames, array_flip($account->user_ids)));

        return trans_choice('agents.account.audience.users', $others + 1);
    }
}
