<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\UserBelongingsSource;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\AccountBelongings;

/**
 * What users have for themselves alone, such as their accounts and chats, for an owner about to delete one.
 */
final readonly class UserBelongingsReader
{
    public function __construct(private Journal $journal, private AccountBelongings $accounts) {}

    /**
     * What each user has in one line, such as "1 account, 2 chats", by the id of the user; a user who has nothing is
     * left out.
     *
     * @param  list<string>  $userIds
     * @return array<string, string>
     */
    public function linesOf(array $userIds): array
    {
        $sources = $this->journal->extensions()->implementing(UserBelongingsSource::class)->make();
        $lines = [];

        foreach ([$this->accounts, ...$sources] as $source) {
            foreach ($source->belongingsOf($userIds) as $userId => $line) {
                $lines[$userId][] = $line;
            }
        }

        return array_map(static fn (array $parts): string => implode(', ', $parts), $lines);
    }
}
