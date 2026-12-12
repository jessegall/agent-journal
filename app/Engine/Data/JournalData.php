<?php

declare(strict_types=1);

namespace App\Engine\Data;

use Spatie\LaravelData\Data;

/**
 * The base of every Data class of the journal: values that leave the server or are stored, built with ::from(), an
 * MCP tool request included.
 */
abstract class JournalData extends Data
{
    use ConstructsFromTools;
}
