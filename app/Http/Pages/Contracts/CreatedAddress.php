<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A record that names the page that opens once it is created.
 */
interface CreatedAddress
{
    /**
     * The address of the record's own page.
     */
    public function createdAddress(): string;
}
