<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Pages\Page;

/**
 * What the plans pages share, on top of what every page shares: a plan's or a phase's task counts in words.
 */
abstract readonly class PlansPage extends Page
{
    /**
     * The counts in words: 1 of 2 finished · 1 cancelled · 0 unfinished, or 2 of 2 finished when every task is
     * finished, or No tasks.
     */
    protected function progressText(int $finished, int $cancelled, int $total): string
    {
        if ($total === 0) {
            return 'No tasks';
        }

        $words = "{$finished} of {$total} finished";

        if ($finished === $total) {
            return $words;
        }

        $unfinished = $total - $finished - $cancelled;

        return "{$words} · {$cancelled} cancelled · {$unfinished} unfinished";
    }
}
