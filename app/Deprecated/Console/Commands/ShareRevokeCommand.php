<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Console\Concerns\ParsesOptionalOption;
use App\Deprecated\Sharing\Commands\RevokeShare\RevokeShareCommand;
use Illuminate\Console\Command;

/**
 * The owner revokes a share or dismisses a proposal from the command line, under a request key.
 *
 * @deprecated
 */
final class ShareRevokeCommand extends Command
{
    use ParsesOptionalOption;

    protected $signature = 'share:revoke {share : The id of the share} {--request-key= : Send again under the key a failed attempt printed}';

    protected $description = 'Revoke a share or dismiss a proposal';

    public function handle(ConsoleOwner $owner, CommandBus $commands): int
    {
        return $owner->withinKeyed($this->optionalOption('request-key'), fn (string $key): int => $this->revokeShare($commands, $key));
    }

    private function revokeShare(CommandBus $commands, string $key): int
    {
        $summary = $commands->run(new RevokeShareCommand((string) $this->argument('share'), $key))->get();

        $this->line("Share {$summary->number} is {$summary->status->value}.");

        return self::SUCCESS;
    }
}
