<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A record that a form goes on with once it is created, without leaving the page.
 */
interface CreatedReference
{
    /**
     * How the form names the record, such as its id or the version it was made in.
     */
    public function createdReference(): string;
}
