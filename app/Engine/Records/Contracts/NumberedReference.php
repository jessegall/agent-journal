<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

/**
 * A record that tools can name by its short number.
 */
interface NumberedReference
{
    /**
     * The id of the record the tool names.
     */
    public static function idNamedBy(string $reference): string;
}
