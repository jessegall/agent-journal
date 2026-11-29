<?php

declare(strict_types=1);

namespace App\Accounts\Commands\PauseAccountStarts;

use App\Accounts\PausedAccountStarts;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\AccountUseChanged;
use App\Models\Sessions\SessionProcess;
use Generator;

final readonly class PauseAccountStartsHandler implements CommandHandler
{
    /**
     * @return Generator<int, AfterCommit, null, PausedAccountStarts>
     */
    public function handle(PauseAccountStartsCommand $command): Generator
    {
        $sessionIds = SessionProcess::resolveUnresolvedSessionIdsOf($command->account);

        yield new AfterCommit(new AccountUseChanged($command->account));

        return new PausedAccountStarts($command->account, $sessionIds);
    }
}
