<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\ConsoleOwner;
use App\Console\Concerns\ReadsOptionalOption;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareListFilters;
use Illuminate\Console\Command;

/**
 * Lists the journal's shares and proposals for the owner, newest first: number, state, record and deadline, never an
 * address.
 */
final class ShareListCommand extends Command
{
    use ReadsOptionalOption;

    private const int ROWS = 50;

    protected $signature = 'share:list {--state= : Only shares in this state} {--after= : The id the page starts after}';

    protected $description = 'List shares and proposals, newest first';

    public function handle(ConsoleOwner $owner): int
    {
        return $owner->within(function (): int {
            $state = $this->state();
            $after = $this->optionalOption('after');
            $found = Share::findListPage(new ShareListFilters($state, null, null, null, $after), self::ROWS);
            $rows = array_slice($found, 0, self::ROWS);

            $tableRows = array_map(
                fn (Share $share) => [
                    $share->id,
                    $share->number,
                    $share->status->value,
                    "{$share->root_type} {$share->root_id}",
                    $share->expires_at->toIso8601String(),
                ],
                $rows,
            );

            $this->table(['Id', 'Number', 'State', 'Record', 'Expires'], $tableRows);

            if (count($found) > self::ROWS && $rows !== []) {
                $this->line('More: --after='.$rows[array_key_last($rows)]->id);
            }

            return self::SUCCESS;
        });
    }

    private function state(): ShareStatus|null
    {
        if ($this->option('state') === null) {
            return null;
        }

        return ShareStatus::from((string) $this->option('state'));
    }
}
