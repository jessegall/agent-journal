<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Data;

use Spatie\LaravelData\Data;

/**
 * What the owner opening the journal is shown first: the runs still open, in the order the Setups list shows them.
 *
 * @deprecated
 */
final class SetupEntryData extends Data
{
    /**
     * @param  list<string>  $openRunIds
     */
    public function __construct(public readonly array $openRunIds) {}

    public function hasOpenRun(): bool
    {
        return $this->openRunIds !== [];
    }

    /**
     * The run to open: the first still open.
     */
    public function firstOpenRunId(): string
    {
        return $this->openRunIds[0];
    }
}
