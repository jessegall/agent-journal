<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * A page request whose record shows one tab at a time: the tab the address names, or the record's first.
 */
trait ReadsChosenTab
{
    /**
     * The tab the address names after the record, or the first tab when it names none.
     */
    public function chosenTab(string $firstTab): string
    {
        $tab = $this->route('tab');

        if (is_string($tab) && $tab !== '') {
            return $tab;
        }

        return $firstTab;
    }
}
