<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Models\User;

/**
 * Reads under whose name an agent in a container commits: the user whose account it runs on. A repository that has a name
 * and email of its own keeps those.
 */
final readonly class GitIdentityReader
{
    /**
     * The variable that holds the name.
     */
    public const string NAME_VARIABLE = 'JOURNAL_GIT_NAME';

    /**
     * The variable that holds the email.
     */
    public const string EMAIL_VARIABLE = 'JOURNAL_GIT_EMAIL';

    /**
     * The name and email as variables of the driver; none for an account whose user is gone.
     */
    public function variablesFor(string $accountId): EnvironmentVariableBag
    {
        $variables = new EnvironmentVariableBag();
        $ownerId = Account::query()->whereKey($accountId)->select('owner_actor_id');

        foreach (User::query()->whereIn('id', $ownerId)->get() as $user) {
            $variables = $variables->with(self::NAME_VARIABLE, $user->name)->with(self::EMAIL_VARIABLE, $user->email);
        }

        return $variables;
    }
}
