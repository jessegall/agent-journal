<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\ConsoleOwner;
use App\Bus\Contracts\CommandBus;
use App\Console\Concerns\ParsesOptionalOption;
use App\Resolvers\Sharing\SharePreviewResolver;
use App\Sharing\Commands\CreateShare\CreateShareCommand;
use App\Sharing\Support\Share\ShareDuration;
use Illuminate\Console\Command;

/**
 * The owner confirms a saved preview into a share from the command line, under a request key, and prints its number
 * and state; the address is printed only by share:url.
 *
 * @deprecated
 */
final class ShareCreateCommand extends Command
{
    use ParsesOptionalOption;

    protected $signature = 'share:create {preview : The id of the saved preview} {--minutes= : How long the share lasts; seven days when left out} {--request-key= : Send again under the key a failed attempt printed}';

    protected $description = 'Share a record from a saved preview';

    public function handle(ConsoleOwner $owner, CommandBus $commands): int
    {
        return $owner->withinKeyed($this->optionalOption('request-key'), fn (string $key): int => $this->createShare($commands, $key));
    }

    private function minutes(): int
    {
        if ($this->option('minutes') === null) {
            return ShareDuration::STANDARD_MINUTES;
        }

        return (int) $this->option('minutes');
    }

    private function createShare(CommandBus $commands, string $key): int
    {
        $preview = SharePreviewResolver::one((string) $this->argument('preview'))->resolve();
        $minutes = $this->minutes();
        $summary = $commands->run(new CreateShareCommand($preview->id, $preview->checksum, $minutes, $key))->get();

        $this->line("Share {$summary->number} ({$summary->shareId}) is {$summary->status->value}.");

        return self::SUCCESS;
    }
}
