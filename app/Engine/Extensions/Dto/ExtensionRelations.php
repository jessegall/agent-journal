<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;

/**
 * The tables and sequences an extension has in the database.
 */
final class ExtensionRelations extends JournalDto
{
    /**
     * @param  list<string>  $tables
     * @param  list<string>  $sequences
     */
    public function __construct(
        public readonly array $tables = [],
        public readonly array $sequences = [],
    ) {}
}
