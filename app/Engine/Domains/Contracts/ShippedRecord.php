<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Domains\Data\ShippedPartValueData;

/**
 * A record the journal or an extension may ship, which a user changes part by part. Its class uses ComesShipped.
 */
interface ShippedRecord
{
    /**
     * Each part the journal ships of the record as one text, by the name of the part.
     *
     * @return array<string, string>
     */
    #[KeyedByName('the name of each shipped part')]
    public function shippedPartValues(): array;

    /**
     * Gives the part the value its text stands for, without saving.
     */
    public function setShippedPart(ShippedPartValueData $given): void;

    /**
     * Whether the journal or an extension ships it.
     */
    public function isShipped(): bool;

    /**
     * The parts that differ from what was shipped when it was last taken over.
     *
     * @return list<string>
     */
    public function changedParts(): array;

    /**
     * The changed parts the journal now ships another text of.
     *
     * @return list<string>
     */
    public function partsWithNewVersion(): array;

    /**
     * The parts the last reset replaced.
     *
     * @return list<string>
     */
    public function replacedParts(): array;
}
