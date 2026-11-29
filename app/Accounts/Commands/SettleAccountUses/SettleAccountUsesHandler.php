<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SettleAccountUses;

use App\Accounts\Exceptions\AccountInUse;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\AccountUseChanged;
use App\Models\Sessions\SessionProcess;
use Generator;

final readonly class SettleAccountUsesHandler implements CommandHandler
{
    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    public function handle(SettleAccountUsesCommand $command): Generator
    {
        $running = SessionProcess::countUnresolvedOf($command->account);

        if ($running > 0) {
            throw AccountInUse::forAccount($command->account, $running);
        }

        yield new AfterCommit(new AccountUseChanged($command->account));
    }
}
