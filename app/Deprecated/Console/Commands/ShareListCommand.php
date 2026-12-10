<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Console\Concerns\ParsesOptionalOption;
use App\Deprecated\Resolvers\Sharing\ShareListPageResolver;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Support\ShareListSelection;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Lists the journal's shares and proposals for the owner, newest first: number, state, record and deadline, never an
 * address.
 *
 * @deprecated
 */
final class ShareListCommand extends Command
{
    use ParsesOptionalOption;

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
        $found = ShareListPageResolver::filteredBy($selection)->resolve();
        $records = $found->take(Share::LIST_PAGE_SIZE);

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
     *
     * @phpstan-assert-if-true !=null $last
     */
    private function hasAnotherSharePage(
        Collection $found,
        Share|null $last = null,
    ): bool {
        return count($found) > Share::LIST_PAGE_SIZE && $last !== null;
    }
}
