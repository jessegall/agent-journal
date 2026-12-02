<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * A page request whose record shows one tab at a time: the tab the address names, or the record's first.
 */
trait ReadsChosenTab
{
    public function chosenTab(string $firstTab): string
    {
        if ($this->filled('tab')) {
            return $this->string('tab')->toString();
        }

        return $firstTab;
    }
}
