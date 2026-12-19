<?php

declare(strict_types=1);

namespace App\Engine\Search\Contracts;

use App\Engine\Search\SearchHit;

/**
 * A record that says how it shows among the results of a search.
 */
interface SearchableRecord
{
    /**
     * How the record shows among the results.
     */
    public function searchHit(): SearchHit;
}
