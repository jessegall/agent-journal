<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A record that says what the user reads once it is created.
 */
interface CreatedNotice
{
    /**
     * What the user reads once the record is created.
     */
    public function createdNotice(): string;
}
