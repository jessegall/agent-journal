<?php

declare(strict_types=1);

namespace App\Http\Help\Contracts;

/**
 * The first page of the help as an extension fills it, in place of the journal's own, which moves one step behind it.
 */
interface HelpFrontExtension
{
    /**
     * The title of the first page.
     */
    public function title(): string;

    /**
     * The one line under the title.
     */
    public function line(): string;

    /**
     * The keys of its own help subjects that stand on the first page, in that order.
     *
     * @return list<string>
     */
    public function subjects(): array;
}
