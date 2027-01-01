<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Removes the folder of a deleted account once no agent waits for another account, as an agent that moves takes its
 * sessions along from there.
 */
#[RunEvery(30)]
#[ReadsWholeTable('a clean-up that compares every account folder with every agent', ['agents'])]
#[Queue('long'), Connection('long')]
final class RemoveFolderOfDeletedAccount implements BusMessage, ShouldQueue
{
    /**
     * Keeps the folders of the accounts there are and of those an agent still names.
     */
    public function handle(LoginFileWriter $logins): void
    {
        $namedByAgents = Agent::query()->distinct()->pluck('account_id');
        $kept = Account::query()->pluck('id')->concat($namedByAgents)->filter()->unique()->values()->all();

        $logins->removeFoldersExcept($kept);
    }
}
