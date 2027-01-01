<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Integrations\Commands\RequestUpdateUse\RequestUpdateUseCommand;
use Domain\Integrations\Support\OwnerGithubKeyReader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Has each owner of the journal choose once whether updates may use their GitHub account, when it reads the private
 * repository the journal comes from.
 */
#[RunEvery(30)]
#[Queue('long'), Connection('long')]
final class UpdateUseRequester implements BusMessage, ShouldQueue
{
    /**
     * Shows the question at each account whose user did not choose yet.
     */
    public function handle(OwnerGithubKeyReader $reader, CommandBus $commands): void
    {
        foreach ($reader->pendingAccountIds() as $accountId) {
            $commands->dispatch(new RequestUpdateUseCommand($accountId));
        }
    }
}
