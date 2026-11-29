<?php

declare(strict_types=1);

namespace App\Accounts\Commands\HoldAccountUses;

use App\Accounts\HeldAccountUses;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\AccountUseChanged;
use App\Models\Sessions\SessionProcess;
use Generator;

final readonly class HoldAccountUsesHandler implements CommandHandler
{
    /**
     * @return Generator<int, AfterCommit, null, HeldAccountUses>
     */
    public function handle(HoldAccountUsesCommand $command): Generator
    {
        $sessionIds = SessionProcess::resolveUnresolvedSessionIdsOf($command->account);

        yield new AfterCommit(new AccountUseChanged($command->account));

        return new HeldAccountUses($command->account, $sessionIds);
    }
}
