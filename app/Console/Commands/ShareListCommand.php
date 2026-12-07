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
        $selection = new ShareListSelection($state, null, null, null, $after);
        $found = ShareResolver::filteredNewestFirst($selection, self::RECORDS)->many()->resolve()->values();
        $records = $found->take(self::RECORDS);

        $tableRecords = $records->map(
            fn (Share $share) => [
                $share->id,
                $share->number,
                $share->status->value,
                "{$share->root_type} {$share->root_id}",
                $share->expires_at->toIso8601String(),
            ],
        )->all();

        $this->table(['Id', 'Number', 'State', 'Record', 'Expires'], $tableRecords);

        $last = $records->last();

        if ($this->hasAnotherSharePage($found, $last)) {
            $this->line('More: --after='.$last->id);
        }

        return self::SUCCESS;
    }

    /**
     * @param  \Illuminate\Support\Collection<*, *>  $found
     * @phpstan-assert-if-true !=null $last
     */
    private function hasAnotherSharePage(
        \Illuminate\Support\Collection $found,
        \App\Sharing\Models\Share|null $last = null,
    ): bool
    {
        return count($found) > self::RECORDS && $last !== null;
    }
}
