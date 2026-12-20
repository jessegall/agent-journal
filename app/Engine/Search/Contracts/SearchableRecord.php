<?php

declare(strict_types=1);

namespace App\Engine\Search\Contracts;

use App\Engine\Search\SearchHit;

/**
 * A record whose texts are searched, and that says how it shows among the results.
 */
interface SearchableRecord
{
    /**
     * The attributes that are searched, the one that names the record first. One of a relation is written with the
     * relation before it, such as messages.body, and is searched inside the record.
     *
     * @return non-empty-list<string>
     */
    public static function searchedAttributes(): array;

    /**
     * How the record shows among the results.
     */
    public function searchHit(): SearchHit;
}
