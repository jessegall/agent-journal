<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Shell\Parsing\Dtos\ArgumentValue;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;

/**
 * Reads one kind of argument value at the cursor.
 */
interface ArgumentValueReader
{
    /**
     * Whether a value of this kind starts at the cursor.
     */
    public function reads(LexingCursor $cursor): bool;

    /**
     * Reads the value at the cursor and moves the cursor past it.
     */
    public function read(LexingCursor $cursor): ArgumentValue;
}
