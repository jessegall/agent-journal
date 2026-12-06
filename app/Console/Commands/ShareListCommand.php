<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\ConsoleOwner;
use App\Console\Concerns\ReadsOptionalOption;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareListSelection;
use Illuminate\Console\Command;

/**
 * Lists the journal's shares and proposals for the owner, newest first: number, state, record and deadline, never an
 * address.
 */
final class ShareListCommand extends Command
{
    use ReadsOptionalOption;

    private const int RECORDS = 50;

    protected $signature = 'share:list {--state= : Only shares in this state} {--after= : The id the page starts after}';

    protected $description = 'List shares and proposals, newest first';

    public function handle(ConsoleOwner $owner): int
    {
        return $owner->within($this->printShares(...));
    }

    private function state(): ShareStatus|null
    {
        if ($this->option('state') === null) {
            return null;
        }

        return ShareStatus::from((string) $this->option('state'));
    }

    private function printShares(): int
    {
        $state = $this->state();
        $after = $this->optionalOption('after');
        $found = array_values(ShareResolver::filteredNewestFirst(new ShareListSelection($state, null, null, null, $after), self::RECORDS)->many()->resolve()->all());
        $records = array_slice($found, 0, self::RECORDS);

        $tableRecords = array_map(
            fn (Share $share) => [
                $share->id,
                $share->number,
                $share->status->value,
                "{$share->root_type} {$share->root_id}",
                $share->expires_at->toIso8601String(),
            ],
            $records,
        );

        $this->table(['Id', 'Number', 'State', 'Record', 'Expires'], $tableRecords);

        if (count($found) > self::RECORDS && $records !== []) {
            $this->line('More: --after='.$records[array_key_last($records)]->id);
        }

        return self::SUCCESS;
    }
}
