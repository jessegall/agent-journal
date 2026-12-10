<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Agents\TurnStartService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * One child of the dispatcher: starts the turn of the dispatch it was handed the claim of, and ends.
 *
 * @deprecated
 */
final class DispatchTurnCommand extends Command
{
    protected $signature = 'agents:dispatch-turn {request : The turn request\'s id} {claim : The claim the dispatcher took}';

    protected $description = 'Start the turn of one claimed dispatch';

    public function handle(TurnStartService $turns): int
    {
        $requestId = (string) $this->argument('request');
        $claim = (string) $this->argument('claim');

        if ($this->hasInvalidDispatchIdentity($requestId, $claim)) {
            return self::INVALID;
        }

        $turns->dispatch($requestId, $claim);

        return self::SUCCESS;
    }

    private function hasInvalidDispatchIdentity(string $requestId, string $claim): bool
    {
        return ! Str::isUlid($requestId) || ! Str::isUuid($claim);
    }
}
