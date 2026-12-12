<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A domain whose records can be shown as a card.
 */
interface RecordCardProvider
{
    /**
     * The cards the domain has, one for each type of record.
     *
     * @return list<class-string<RecordCard>>
     */
    public function recordCards(): array;
}
