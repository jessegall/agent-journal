<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A record with a page of its own, which a record about it can open.
 */
interface AddressedRecord
{
    /**
     * The address of the record's own page.
     */
    public function address(): string;

    /**
     * What opening the record is called, such as Open record.
     */
    public function openLabel(): string;
}
