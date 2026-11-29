<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Api\Supervision\CancelAskPayload;
use App\Bus\Attributes\Console\JournalRoute;
use App\CommandRules\Enums\JournalRouteType;
use App\Console\Concerns\RunsApiPipelines;
use Illuminate\Console\Command;

#[JournalRoute(JournalRouteType::Write)]
final class CancelAskCommand extends Command
{
    use RunsApiPipelines;

    protected $signature = 'ask:cancel {ask} {--request-key=} {--json}';

    protected $description = 'Withdraw an ask you submitted';

    public function handle(): int
    {
        return $this->runCall(CancelAskPayload::from([
            'id' => (string) $this->argument('ask'),
            'requestKey' => $this->requestKey(),
        ]));
    }
}
